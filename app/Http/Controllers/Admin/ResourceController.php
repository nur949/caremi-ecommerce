<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductImage;
use App\Support\Uploader;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * One controller for every resource declared in config/admin.php.
 */
class ResourceController extends Controller
{
    protected function resource(string $key): array
    {
        $res = config("admin.resources.$key");
        abort_unless($res, 404);
        return $res + ['key' => $key];
    }

    protected function newModel(array $res): Model
    {
        return new $res['model'];
    }

    public function index(Request $request, string $resource)
    {
        $res = $this->resource($resource);
        $query = $this->newModel($res)->newQuery();

        foreach ($res['columns'] as $col) {
            if (($col['type'] ?? null) === 'relation') {
                $query->with($col['relation']);
            }
            if (($col['type'] ?? null) === 'count') {
                $query->withCount($col['relation']);
            }
        }

        if ($q = trim((string) $request->get('q'))) {
            $query->where(function ($w) use ($res, $q) {
                foreach ($res['search'] ?? [] as $field) {
                    $w->orWhere($field, 'like', "%{$q}%");
                }
            });
        }

        $filterOptions = null;
        if ($f = $res['filter'] ?? null) {
            $relModel = $res['fields'][$f]['model'];
            $fq = $relModel::orderBy($res['fields'][$f]['display']);
            if ($scope = $res['fields'][$f]['scope'] ?? null) {
                $scope[1] === null ? $fq->whereNull($scope[0]) : ($scope[1] === '!null' ? $fq->whereNotNull($scope[0]) : $fq->where($scope[0], $scope[1]));
            }
            $filterOptions = $fq->pluck($res['fields'][$f]['display'], 'id');
            if ($request->filled('filter')) {
                $query->where($f, $request->get('filter'));
            }
        }
        if ($fs = $res['filter_select'] ?? null) {
            $filterOptions = collect($fs[1]);
            if ($request->filled('filter')) {
                $query->where($fs[0], $request->get('filter'));
            }
        }

        [$orderCol, $orderDir] = $res['order'] ?? ['id', 'desc'];
        $query->orderBy($orderCol, $orderDir)->orderByDesc('id');

        if ($request->get('export') && ($res['export'] ?? false)) {
            return $this->export($res, $query->get());
        }

        $items = $query->paginate($res['per_page'] ?? 20)->withQueryString();

        return view('admin.resource.index', compact('res', 'items', 'filterOptions'));
    }

    public function create(string $resource)
    {
        $res = $this->resource($resource);
        $item = $this->newModel($res);
        foreach ($res['fields'] as $name => $field) {
            if (array_key_exists('default', $field)) {
                $item->{$name} = $field['default'];
            }
            if (! empty($field['default_now'])) {
                $item->{$name} = now();
            }
        }
        return view('admin.resource.form', compact('res', 'item'));
    }

    public function store(Request $request, string $resource)
    {
        $res = $this->resource($resource);
        $item = $this->newModel($res);
        $this->save($request, $res, $item);
        return redirect()->route('admin.resource.edit', [$resource, $item->id])
            ->with('success', $res['singular'].' created.');
    }

    public function edit(string $resource, int $id)
    {
        $res = $this->resource($resource);
        $item = $this->newModel($res)->findOrFail($id);
        return view('admin.resource.form', compact('res', 'item'));
    }

    public function update(Request $request, string $resource, int $id)
    {
        $res = $this->resource($resource);
        $item = $this->newModel($res)->findOrFail($id);
        $this->save($request, $res, $item);
        return back()->with('success', $res['singular'].' saved.');
    }

    public function destroy(string $resource, int $id)
    {
        $res = $this->resource($resource);
        $item = $this->newModel($res)->findOrFail($id);
        if (($p = $res['protect_delete'] ?? null) && $item->{$p}) {
            return back()->with('error', 'This is a system page. Deactivate it instead of deleting.');
        }
        foreach ($res['fields'] as $name => $field) {
            if (in_array($field['type'], ['image', 'file', 'video'])) {
                Uploader::delete($item->{$name});
            }
        }
        if (isset($res['fields']['gallery'])) {
            foreach ($item->images as $img) {
                Uploader::delete($img->image);
            }
        }
        $item->delete();
        Cache::forget('site_settings');
        Cache::forget('nav_menu');
        return redirect()->route('admin.resource.index', $resource)->with('success', $res['singular'].' deleted.');
    }

    public function toggle(Request $request, string $resource, int $id)
    {
        $res = $this->resource($resource);
        $field = $request->get('field', 'is_active');
        abort_unless(($res['fields'][$field]['type'] ?? null) === 'toggle', 422);
        $item = $this->newModel($res)->findOrFail($id);
        $item->{$field} = ! $item->{$field};
        $item->save();

        return response()->json(['value' => (bool) $item->{$field}]);
    }

    public function deleteImage(int $id)
    {
        $img = ProductImage::findOrFail($id);
        Uploader::delete($img->image);
        $img->delete();
        return response()->json(['ok' => true]);
    }

    protected function save(Request $request, array $res, Model $item): void
    {
        $rules = [];
        foreach ($res['fields'] as $name => $field) {
            $rule = $field['rules'] ?? 'nullable';
            if ($field['type'] === 'image' && ! str_contains($rule, 'image')) {
                $rule = str_replace('required_without:id', $item->exists ? 'nullable' : 'required', $rule).'|image|mimes:jpg,jpeg,png,gif,webp|max:8192';
                $rules[$name] = $rule;
                continue;
            }
            if ($field['type'] === 'file') {
                $rules[$name] = 'nullable|file|mimes:'.implode(',', Uploader::DOC_EXT).'|max:51200';
                continue;
            }
            if ($field['type'] === 'video') {
                $rules[$name] = 'nullable|file|mimetypes:video/mp4,video/webm|max:'.(int) ($field['max_kb'] ?? 40960);
                continue;
            }
            if ($field['type'] === 'many') {
                $rules[$name] = 'nullable|array';
                $rules[$name.'.*'] = 'integer|exists:'.(new $field['model'])->getTable().',id';
                continue;
            }
            if ($field['type'] === 'checks') {
                $rules[$name] = 'nullable|array';
                $rules[$name.'.*'] = 'in:'.implode(',', array_keys($field['options']));
                continue;
            }
            if ($field['type'] === 'gallery') {
                $rules['gallery'] = 'nullable|array|max:20';
                $rules['gallery.*'] = 'image|mimes:jpg,jpeg,png,gif,webp|max:8192';
                continue;
            }
            if ($field['type'] === 'hotspots') {
                $rules[$name] = 'nullable|json|max:20000';
                continue;
            }
            if (in_array($field['type'], ['toggle', 'gallery', 'list', 'keyvalue', 'variations'])) {
                continue;
            }
            if ($field['type'] === 'slug') {
                $rules[$name] = 'nullable|max:200|regex:/^[a-z0-9\-]*$/';
                continue;
            }
            if ($field['type'] === 'code_upper') {
                $request->merge([$name => strtoupper(trim((string) $request->input($name)))]);
                $rule .= '|unique:'.$item->getTable().','.$name.($item->exists ? ','.$item->id : '');
            }
            $rules[$name] = $rule;
        }
        $request->validate($rules);

        foreach ($res['fields'] as $name => $field) {
            if (($lock = $field['lock'] ?? null) && $item->exists && $item->{$lock}) {
                continue;
            }
            switch ($field['type']) {
                case 'toggle':
                    $item->{$name} = $request->boolean($name);
                    break;
                case 'many':
                    break;
                case 'checks':
                    if ($request->boolean($name.'_present')) {
                        $item->{$name} = array_values(array_intersect(array_keys($field['options']), (array) $request->input($name, [])));
                    }
                    break;
                case 'image':
                case 'file':
                case 'video':
                    if ($request->hasFile($name)) {
                        Uploader::delete($item->{$name});
                        $item->{$name} = Uploader::store($request->file($name), $res['key']);
                    } elseif ($request->boolean("remove_$name") && ! str_contains($field['rules'] ?? '', 'required')) {
                        Uploader::delete($item->{$name});
                        $item->{$name} = null;
                    }
                    break;
                case 'gallery':
                case 'variations':
                    break;
                case 'hotspots':
                    // Pins as [{product_id, x, y}], x and y in percent; unknown products and stray values are dropped.
                    $pins = collect(json_decode((string) $request->input($name), true) ?: [])
                        ->filter(fn ($p) => is_array($p) && isset($p['product_id'], $p['x'], $p['y']))
                        ->map(fn ($p) => ['product_id' => (int) $p['product_id'], 'x' => round(min(100, max(0, (float) $p['x'])), 2), 'y' => round(min(100, max(0, (float) $p['y'])), 2)])
                        ->take(12)->values();
                    $known = \App\Models\Product::whereIn('id', $pins->pluck('product_id'))->pluck('id')->all();
                    $validPins = $pins->filter(fn ($p) => in_array($p['product_id'], $known, true))->values()->all();

                    if (!empty($validPins)) {
                        $allZero = collect($validPins)->every(fn ($p) => empty($p['x']) && empty($p['y']));
                        if ($allZero && !empty($item->image)) {
                            $validPins = \App\Services\LookLandmarkDetector::autoMapPins($item->image, array_column($validPins, 'product_id'));
                        }
                    }

                    $item->{$name} = $validPins;
                    break;
                case 'list':
                    $lines = preg_split('/\r\n|\r|\n/', (string) $request->input($name));
                    $item->{$name} = array_values(array_filter(array_map(fn ($l) => clean_dashes(trim($l)), $lines), 'strlen'));
                    break;
                case 'keyvalue':
                    $keys = $request->input("{$name}_keys", []);
                    $vals = $request->input("{$name}_values", []);
                    $pairs = [];
                    foreach ($keys as $i => $k) {
                        if (trim((string) $k) !== '') {
                            $pairs[] = ['label' => clean_dashes(trim($k)), 'value' => clean_dashes(trim((string) ($vals[$i] ?? '')))];
                        }
                    }
                    $item->{$name} = $pairs;
                    break;
                case 'slug':
                    $slug = Str::slug($request->input($name) ?: $request->input($field['source']));
                    $item->{$name} = $this->uniqueSlug($item, $name, $slug ?: Str::random(6));
                    break;
                case 'belongs':
                    $val = $request->input($name) ?: null;
                    if (! empty($field['self']) && $item->exists && (int) $val === $item->id) {
                        $val = null;
                    }
                    $item->{$name} = $val;
                    break;
                case 'number':
                    $item->{$name} = $request->input($name) === null ? ($field['default'] ?? 0) : (int) $request->input($name);
                    break;
                case 'money':
                    $item->{$name} = $request->filled($name) ? round((float) $request->input($name), 2) : null;
                    break;
                case 'code_upper':
                    $item->{$name} = strtoupper(trim((string) $request->input($name)));
                    break;
                case 'richtext':
                    $item->{$name} = $request->filled($name) ? \App\Support\Sanitizer::html(clean_dashes($request->input($name))) : null;
                    break;
                case 'url':
                    $url = trim((string) $request->input($name));
                    $item->{$name} = preg_match('#^https?://#i', $url) ? $url : null;
                    break;
                case 'textarea':
                case 'text':
                    $item->{$name} = $request->filled($name) ? clean_dashes($request->input($name)) : null;
                    break;
                default:
                    $item->{$name} = $request->input($name);
            }
        }

        $item->save();

        if ($item instanceof \App\Models\Product && ($request->has('variations') || $request->has('variations_name') || $request->boolean('variations_present'))) {
            $savedIds = [];
            $legacyVariants = [];

            if ($request->has('variations') && is_array($request->input('variations'))) {
                $rawVars = array_values($request->input('variations'));
                foreach ($rawVars as $i => $row) {
                    if (! is_array($row)) {
                        continue;
                    }
                    $vId = ! empty($row['id']) ? (int) $row['id'] : null;
                    $vName = clean_dashes(trim((string) ($row['name'] ?? '')));
                    if ($vName === '') {
                        continue;
                    }

                    $vSku = trim((string) ($row['sku'] ?? '')) ?: null;
                    $vPrice = isset($row['price']) && $row['price'] !== '' ? round((float) $row['price'], 2) : round((float) $item->price, 2);
                    $vSale = ! empty($row['sale_price']) ? round((float) $row['sale_price'], 2) : null;
                    $vStock = isset($row['stock']) && $row['stock'] !== '' ? (int) $row['stock'] : (int) ($item->stock ?? 10);
                    $isActive = ! empty($row['is_active']);

                    if ($vPrice <= 0 && (float) $item->price > 0) {
                        $vPrice = round((float) $item->price, 2);
                    }

                    if ($vPrice <= 0) {
                        continue;
                    }

                    if ($vSku === null && $item->sku) {
                        $vSku = $item->sku.'-'.Str::slug($vName);
                    }

                    if ($vSku !== null) {
                        $baseSku = $vSku;
                        $suffix = 1;
                        while (\App\Models\ProductVariation::where('sku', $vSku)->when($vId, fn ($q) => $q->where('id', '!=', $vId))->exists()) {
                            $vSku = $baseSku.'-'.$item->id.'-'.$suffix++;
                        }
                    }

                    $payload = [
                        'product_id' => $item->id,
                        'name' => $vName,
                        'sku' => $vSku,
                        'price' => $vPrice,
                        'sale_price' => $vSale,
                        'stock' => $vStock,
                        'sort_order' => $i + 1,
                        'is_active' => $isActive,
                    ];

                    if ($vId && ($existing = $item->allVariations()->find($vId))) {
                        $existing->update($payload);
                        $savedIds[] = $existing->id;
                    } else {
                        $var = $item->allVariations()->firstOrNew(['name' => $vName]);
                        $var->fill($payload)->save();
                        $savedIds[] = $var->id;
                    }

                    if ($isActive) {
                        $legacyVariants[] = implode('|', array_filter([$vName, $vPrice, $vSale, $vSku, $vStock], fn ($x) => $x !== null));
                    }
                }
            } elseif ($request->has('variations_name')) {
                $names = (array) $request->input('variations_name', []);
                $skus = (array) $request->input('variations_sku', []);
                $prices = (array) $request->input('variations_price', []);
                $sales = (array) $request->input('variations_sale', []);
                $stocks = (array) $request->input('variations_stock', []);

                foreach ($names as $i => $vName) {
                    $vName = clean_dashes(trim((string) $vName));
                    if ($vName === '') {
                        continue;
                    }
                    $vSku = trim((string) ($skus[$i] ?? '')) ?: null;
                    $vPrice = round((float) ($prices[$i] ?? 0), 2);
                    $vSale = ! empty($sales[$i]) ? round((float) $sales[$i], 2) : null;
                    $vStock = isset($stocks[$i]) && $stocks[$i] !== '' ? (int) $stocks[$i] : (int) $item->stock;

                    if ($vPrice <= 0) {
                        continue;
                    }

                    if ($vSku !== null) {
                        $conflict = \App\Models\ProductVariation::where('sku', $vSku)
                            ->where('product_id', '!=', $item->id)
                            ->exists();
                        if ($conflict) {
                            $vSku .= '-'.$item->id.'-'.($i + 1);
                        }
                    }

                    $var = $item->allVariations()->firstOrNew(['name' => $vName]);
                    $var->fill([
                        'product_id' => $item->id,
                        'sku' => $vSku,
                        'price' => $vPrice,
                        'sale_price' => $vSale,
                        'stock' => $vStock,
                        'sort_order' => $i + 1,
                        'is_active' => true,
                    ])->save();
                    $savedIds[] = $var->id;

                    $legacyVariants[] = implode('|', array_filter([$vName, $vPrice, $vSale, $vSku, $vStock], fn ($x) => $x !== null));
                }
            }

            $item->allVariations()->whereNotIn('id', $savedIds)->delete();
            $item->forceFill(['variants' => ! empty($legacyVariants) ? $legacyVariants : null])->saveQuietly();
        }

        foreach ($res['fields'] as $name => $field) {
            if ($field['type'] === 'many' && $request->boolean($name.'_present')) {
                $item->{$field['relation']}()->sync(array_map('intval', (array) $request->input($name, [])));
            }
        }

        if (isset($res['fields']['gallery']) && $request->hasFile('gallery')) {
            $max = (int) $item->images()->max('sort_order');
            foreach ((array) $request->file('gallery') as $file) {
                if ($file && $file->isValid() && str_starts_with((string) $file->getMimeType(), 'image/')) {
                    $item->images()->create(['image' => Uploader::store($file, $res['key']), 'sort_order' => ++$max]);
                }
            }
        }

        Cache::forget('site_settings');
        Cache::forget('nav_menu');
    }

    protected function uniqueSlug(Model $item, string $column, string $slug): string
    {
        $base = $slug;
        $i = 2;
        while ($item->newQuery()->where($column, $slug)->when($item->exists, fn ($q) => $q->where('id', '!=', $item->id))->exists()) {
            $slug = $base.'-'.$i++;
        }
        return $slug;
    }

    protected function export(array $res, $rows)
    {
        $cols = array_keys($res['columns']);
        $out = fopen('php://temp', 'r+');
        fputcsv($out, $cols);
        foreach ($rows as $row) {
            fputcsv($out, array_map(fn ($c) => \App\Support\Sanitizer::csvCell((string) $row->{$c}), $cols));
        }
        rewind($out);
        $csv = stream_get_contents($out);
        return response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="'.$res['key'].'-'.now()->format('Y-m-d').'.csv"',
        ]);
    }
}
