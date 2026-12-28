@php
    /** @var string $name @var array $field @var mixed $value @var bool $locked */
    $type = $field['type'];
    $id = 'f_'.$name;
    $locked = $locked ?? false;
    $value = old($name, $value);
    $showWhen = $field['show_when'] ?? null;
@endphp
<div class="mb-3" @if ($showWhen) data-show-when="{{ $showWhen[0] }}" data-show-values="{{ implode(',', $showWhen[1]) }}" @endif>
    @if ($type === 'toggle')
        <label class="form-check form-switch">
            <input type="hidden" name="{{ $name }}" value="0">
            <input class="form-check-input" type="checkbox" name="{{ $name }}" value="1" id="{{ $id }}" @checked($value)>
            <span class="form-check-label">{{ $field['label'] }}</span>
        </label>
    @else
        <label class="form-label" for="{{ $id }}">{{ $field['label'] }}@if (str_contains($field['rules'] ?? '', 'required'))<span class="text-danger"> *</span>@endif</label>

        @switch($type)
            @case('textarea')
            @case('code')
                <textarea class="form-control {{ $type === 'code' ? 'font-monospace small' : '' }}" id="{{ $id }}" name="{{ $name }}" rows="{{ $field['rows'] ?? 3 }}">{{ $value }}</textarea>
                @break

            @case('richtext')
                <input type="hidden" name="{{ $name }}" id="{{ $id }}" value="{{ $value }}">
                <div data-richtext="{{ $id }}"></div>
                @break

            @case('money')
                <div class="input-group">
                    <span class="input-group-text">{{ setting('currency_symbol', 'Tk') }}</span>
                    <input type="number" step="0.01" min="0" class="form-control" id="{{ $id }}" name="{{ $name }}" value="{{ $value !== null && $value !== '' ? (float) $value : '' }}">
                </div>
                @break

            @case('code_upper')
                <input type="text" class="form-control text-uppercase font-monospace" id="{{ $id }}" name="{{ $name }}" value="{{ $value }}">
                @break

            @case('number')
                <input type="number" class="form-control" id="{{ $id }}" name="{{ $name }}" value="{{ $value }}">
                @break

            @case('secret')
                {{-- Never echo stored secrets back into the page. --}}
                <input type="password" class="form-control" id="{{ $id }}" name="{{ $name }}" value="" autocomplete="new-password"
                       placeholder="{{ $value ? 'Saved. Leave empty to keep it.' : 'Not set' }}">
                @if ($value)
                    <label class="form-check mt-1 small"><input class="form-check-input" type="checkbox" name="remove_{{ $name }}" value="1"> <span class="form-check-label">Clear the saved value</span></label>
                @endif
                @break

            @case('email')
            @case('url')
                <input type="{{ $type }}" class="form-control" id="{{ $id }}" name="{{ $name }}" value="{{ $value }}">
                @break

            @case('datetime')
                <input type="datetime-local" class="form-control" id="{{ $id }}" name="{{ $name }}" value="{{ $value ? \Illuminate\Support\Carbon::parse($value)->format('Y-m-d\TH:i') : '' }}">
                @break

            @case('slug')
                <div class="input-group">
                    <span class="input-group-text text-secondary small">/</span>
                    <input type="text" class="form-control" id="{{ $id }}" name="{{ $name }}" value="{{ $value }}" data-slug-source="{{ $field['source'] }}" @readonly($locked) placeholder="Generated automatically">
                </div>
                @break

            @case('select')
                <select class="form-select" id="{{ $id }}" name="{{ $name }}" @disabled($locked)>
                    @foreach ($field['options'] as $val => $label)
                        <option value="{{ $val }}" @selected((string) $value === (string) $val)>{{ $label }}</option>
                    @endforeach
                </select>
                @break

            @case('belongs')
                @php
                    $q = $field['model']::query()->orderBy($field['display']);
                    if (! empty($field['scope'])) {
                        // ['parent_id', null] keeps top-level rows, ['parent_id', '!null'] keeps children.
                        [$sc, $sv] = $field['scope'];
                        $sv === null ? $q->whereNull($sc) : ($sv === '!null' ? $q->whereNotNull($sc) : $q->where($sc, $sv));
                    }
                    if (! empty($field['self']) && isset($item) && $item->exists) { $q->where('id', '!=', $item->id); }
                    $groupBy = $field['group_by'] ?? null;
                    $opts = $groupBy
                        ? $q->with($groupBy)->get()->groupBy(fn ($r) => $r->{$groupBy}?->{$field['display']} ?? 'Other')->sortKeys()
                        : $q->pluck($field['display'], 'id');
                @endphp
                <select class="form-select" id="{{ $id }}" name="{{ $name }}">
                    <option value="">None</option>
                    @if ($groupBy)
                        @foreach ($opts as $groupLabel => $rows)
                            <optgroup label="{{ $groupLabel }}">
                                @foreach ($rows as $row)
                                    <option value="{{ $row->id }}" @selected((string) $value === (string) $row->id)>{{ $row->{$field['display']} }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    @else
                        @foreach ($opts as $val => $label)
                            <option value="{{ $val }}" @selected((string) $value === (string) $val)>{{ $label }}</option>
                        @endforeach
                    @endif
                </select>
                @break

            @case('icon')
                <div class="icon-picker">
                    <input type="radio" name="{{ $name }}" value="" id="{{ $id }}_none" @checked(! $value)>
                    <label for="{{ $id }}_none" title="None" class="small text-secondary">None</label>
                    @foreach (\App\Support\Icon::options() as $key => $label)
                        <input type="radio" name="{{ $name }}" value="{{ $key }}" id="{{ $id }}_{{ $key }}" @checked($value === $key)>
                        <label for="{{ $id }}_{{ $key }}" title="{{ $label }}">{!! icon($key) !!}</label>
                    @endforeach
                </div>
                @break

            @case('image')
                <div class="image-field">
                    <img src="{{ media($value) }}" id="{{ $id }}_preview" class="preview {{ $value ? '' : 'd-none' }}" alt="">
                    <div class="flex-fill">
                        <input type="file" class="form-control" id="{{ $id }}" name="{{ $name }}" accept="image/*" data-preview="{{ $id }}_preview">
                        @if ($value && ! str_contains($field['rules'] ?? '', 'required'))
                            <label class="form-check mt-2 mb-0">
                                <input type="checkbox" class="form-check-input" name="remove_{{ $name }}" value="1">
                                <span class="form-check-label small text-secondary">Remove current image</span>
                            </label>
                        @endif
                    </div>
                </div>
                @break

            @case('hotspots')
                @php
                    $pinProducts = \App\Models\Product::active()->orderBy('name')->get(['id', 'name', 'brand']);
                    $source = $field['source'] ?? 'image';
                @endphp
                <div class="hotspot-editor" data-hotspots data-source="f_{{ $source }}">
                    <input type="hidden" name="{{ $name }}" value="{{ json_encode(is_array($value) ? $value : (json_decode((string) $value, true) ?: [])) }}" data-hotspots-input>
                    <div class="d-flex justify-content-between align-items-center mb-2 gap-2 flex-wrap">
                        <div class="flex-grow-1">
                            <select class="form-select" data-hotspots-product aria-label="Product for the next pin">
                                @foreach ($pinProducts as $p)
                                    <option value="{{ $p->id }}">{{ $p->brand ? $p->brand.' - ' : '' }}{{ $p->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <button type="button" class="btn btn-sm btn-outline-primary text-nowrap" data-hotspots-detect-btn data-detect-url="{{ route('admin.looks.detect-pins') }}">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon"><path d="M12 3l1.5 5.5l5.5 1.5l-5.5 1.5l-1.5 5.5l-1.5 -5.5l-5.5 -1.5l5.5 -1.5z"/><path d="M19 16l1 3l3 1l-3 1l-1 3l-1 -3l-3 -1l3 -1z"/></svg>
                                Auto-Detect Positions
                            </button>
                        </div>
                    </div>
                    <div class="hotspot-stage" data-hotspots-stage>
                        <img src="{{ media($item->{$source} ?? null) }}" alt="" data-hotspots-img class="{{ ($item->{$source} ?? null) ? '' : 'd-none' }}">
                        <p class="hotspot-empty {{ ($item->{$source} ?? null) ? 'd-none' : '' }}" data-hotspots-empty>Choose the look photo above first.</p>
                    </div>
                    <small class="text-secondary d-block mt-2">Click image to add a pin for selected product, or drag existing pins. Use <strong>Auto-Detect Positions</strong> to automatically align pins to face landmarks (eye, cheek, lips) and product bottle.</small>
                    <ol class="hotspot-list" data-hotspots-list></ol>
                    <script type="application/json" data-hotspots-names nonce="{{ $cspNonce ?? '' }}">@json($pinProducts->mapWithKeys(fn ($p) => [$p->id => ($p->brand ? $p->brand.' - ' : '').$p->name]))</script>
                </div>
                @break

            @case('file')
                <input type="file" class="form-control" id="{{ $id }}" name="{{ $name }}" accept="{{ $field['accept'] ?? '' }}">
                @if ($value)
                    <div class="d-flex gap-3 align-items-center mt-2 small">
                        <a href="{{ media($value) }}" target="_blank" rel="noopener">{!! icon('file-text') !!} {{ basename($value) }}</a>
                        <label class="form-check m-0"><input type="checkbox" class="form-check-input" name="remove_{{ $name }}" value="1"><span class="form-check-label text-secondary">Remove</span></label>
                    </div>
                @endif
                @break

            @case('many')
                @php
                    $chosen = collect(old($name, isset($item) && $item->exists ? $item->{$field['relation']}->pluck('id')->all() : []))->map(fn ($v) => (int) $v)->all();
                    $choices = $field['model']::query()->orderBy($field['display'])->pluck($field['display'], 'id');
                @endphp
                <input type="hidden" name="{{ $name }}_present" value="1">
                @if ($choices->count() > 30)
                    <input type="search" class="form-control form-control-sm mb-2" data-many-search placeholder="Search {{ strtolower($field['label']) }}..." aria-label="Search">
                @endif
                <div class="many-field {{ $choices->count() > 30 ? 'many-long' : '' }}">
                    @forelse ($choices as $val => $label)
                        <label class="form-check form-check-inline m-0">
                            <input class="form-check-input" type="checkbox" name="{{ $name }}[]" value="{{ $val }}" @checked(in_array($val, $chosen, true))>
                            <span class="form-check-label">{{ $label }}</span>
                        </label>
                    @empty
                        <span class="small text-secondary">Nothing to pick yet.</span>
                    @endforelse
                </div>
                @break

            @case('checks')
                @php $picked = (array) old($name, is_array($value) ? $value : []); @endphp
                <input type="hidden" name="{{ $name }}_present" value="1">
                <div class="many-field">
                    @foreach ($field['options'] as $val => $label)
                        <label class="form-check form-check-inline m-0">
                            <input class="form-check-input" type="checkbox" name="{{ $name }}[]" value="{{ $val }}" @checked(in_array($val, $picked, true))>
                            <span class="form-check-label">{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
                @break

            @case('video')
                <input type="file" class="form-control" id="{{ $id }}" name="{{ $name }}" accept="video/mp4,video/webm">
                @if ($value)
                    <div class="d-flex gap-3 align-items-center mt-2">
                        <video src="{{ media($value) }}" class="rounded border" style="width:120px;aspect-ratio:9/16;object-fit:cover" muted playsinline preload="metadata"></video>
                        <label class="form-check m-0 small"><input type="checkbox" class="form-check-input" name="remove_{{ $name }}" value="1"><span class="form-check-label text-secondary">Remove video</span></label>
                    </div>
                @endif
                @break

            @case('list')
                <textarea class="form-control" id="{{ $id }}" name="{{ $name }}" rows="{{ $field['rows'] ?? 5 }}">{{ is_array($value) ? implode("\n", $value) : $value }}</textarea>
                @break

            @case('keyvalue')
                @php $pairs = is_array($value) ? $value : []; if (! $pairs) { $pairs = [['label' => '', 'value' => '']]; } @endphp
                <div data-kv="{{ $name }}" data-kv-key="{{ $field['key_label'] ?? 'Label' }}" data-kv-value="{{ $field['value_label'] ?? 'Value' }}">
                    <div data-kv-rows>
                        @foreach ($pairs as $pair)
                            <div class="kv-row">
                                <input class="form-control" name="{{ $name }}_keys[]" value="{{ $pair['label'] ?? '' }}" placeholder="{{ $field['key_label'] ?? 'Label' }}">
                                <input class="form-control" name="{{ $name }}_values[]" value="{{ $pair['value'] ?? '' }}" placeholder="{{ $field['value_label'] ?? 'Value' }}">
                                <button type="button" class="btn btn-outline-danger btn-icon" data-kv-remove aria-label="Remove">&times;</button>
                            </div>
                        @endforeach
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-kv-add>{!! icon('plus') !!} Add row</button>
                </div>
                @break

            @case('gallery')
                @if (isset($item) && $item->exists && $item->images->count())
                    <div class="gallery-grid mb-2">
                        @foreach ($item->images as $img)
                            <div class="g-item">
                                <img src="{{ media($img->image) }}" alt="">
                                <button type="button" class="btn btn-sm btn-danger btn-icon g-del" data-gallery-delete="{{ route('admin.product-images.destroy', $img->id) }}" aria-label="Remove">&times;</button>
                            </div>
                        @endforeach
                    </div>
                @endif
                <input type="file" class="form-control" name="gallery[]" accept="image/*" multiple>
                @break

            @case('variations')
                @php
                    $vars = [];
                    if (old('variations') !== null && is_array(old('variations'))) {
                        $vars = array_values(old('variations'));
                    } elseif (isset($item) && $item instanceof \App\Models\Product) {
                        $vars = $item->allVariations->map(fn($v) => [
                            'id' => $v->id,
                            'name' => $v->name,
                            'sku' => $v->sku,
                            'price' => $v->price,
                            'sale_price' => $v->sale_price,
                            'stock' => $v->stock,
                            'is_active' => $v->is_active,
                        ])->all();
                    }
                @endphp
                <input type="hidden" name="variations_present" value="1">
                <div class="card border border-primary-subtle shadow-none mb-2">
                    <div class="card-header bg-light d-flex justify-content-between align-items-center py-2 px-3">
                        <div>
                            <strong class="text-dark"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="me-1 text-primary"><path d="M4 4h6v6h-6z"/><path d="M14 4h6v6h-6z"/><path d="M4 14h6v6h-6z"/><path d="M17 17m-3 0a3 3 0 1 0 6 0a3 3 0 1 0 -6 0"/></svg> Product Variations (Size, Volume, Shade)</strong>
                            <div class="text-muted small">Add multiple options with separate price, offer price, SKU and inventory.</div>
                        </div>
                        <button type="button" class="btn btn-sm btn-primary" onclick="addVariationRow()">
                            {!! icon('plus') !!} Add Variation
                        </button>
                    </div>
                    <div class="table-responsive m-0">
                        <table class="table table-sm table-vcenter table-hover card-table m-0" id="variations-table">
                            <thead class="table-light">
                                <tr>
                                    <th style="min-width:180px;">Option Name <span class="text-danger">*</span></th>
                                    <th style="min-width:150px;">Variation SKU</th>
                                    <th style="min-width:120px;">Regular Price (৳)</th>
                                    <th style="min-width:120px;">Offer Price (৳)</th>
                                    <th style="min-width:100px;">Stock</th>
                                    <th style="width:70px;" class="text-center">Active</th>
                                    <th style="width:50px;"></th>
                                </tr>
                            </thead>
                            <tbody id="variations-tbody">
                                @forelse ($vars as $i => $vr)
                                    <tr class="variation-row">
                                        <td>
                                            <input type="hidden" name="variations[{{ $i }}][id]" value="{{ $vr['id'] }}">
                                            <input type="text" class="form-control form-control-sm" name="variations[{{ $i }}][name]" value="{{ $vr['name'] }}" placeholder="e.g. 50ml, 100ml, Duo Pack" required>
                                        </td>
                                        <td>
                                            <input type="text" class="form-control form-control-sm" name="variations[{{ $i }}][sku]" value="{{ $vr['sku'] }}" placeholder="e.g. SR-BOJ-50ML">
                                        </td>
                                        <td>
                                            <input type="number" step="0.01" min="0" class="form-control form-control-sm" name="variations[{{ $i }}][price]" value="{{ $vr['price'] }}" placeholder="0.00">
                                        </td>
                                        <td>
                                            <input type="number" step="0.01" min="0" class="form-control form-control-sm" name="variations[{{ $i }}][sale_price]" value="{{ $vr['sale_price'] }}" placeholder="Optional">
                                        </td>
                                        <td>
                                            <input type="number" min="0" class="form-control form-control-sm" name="variations[{{ $i }}][stock]" value="{{ $vr['stock'] ?? 10 }}">
                                        </td>
                                        <td class="text-center">
                                            <input type="hidden" name="variations[{{ $i }}][is_active]" value="0">
                                            <input type="checkbox" class="form-check-input" name="variations[{{ $i }}][is_active]" value="1" @checked(!empty($vr['is_active']))>
                                        </td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-sm btn-outline-danger btn-icon" title="Remove" onclick="removeVariationRow(this)">&times;</button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr id="variations-empty-row">
                                        <td colspan="7" class="text-center text-muted py-4">
                                            <div class="mb-1 text-secondary">No variations added yet. Single product mode active.</div>
                                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="addVariationRow()">
                                                {!! icon('plus') !!} Add First Variation
                                            </button>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                <script>
                function addVariationRow() {
                    const tbody = document.getElementById('variations-tbody');
                    const emptyRow = document.getElementById('variations-empty-row');
                    if (emptyRow) {
                        emptyRow.style.display = 'none';
                    }
                    const idx = Date.now();
                    
                    const mainSku = (document.querySelector('input[name="sku"]') || {}).value || '';
                    const mainPrice = (document.querySelector('input[name="price"]') || {}).value || '';
                    const mainSale = (document.querySelector('input[name="sale_price"]') || {}).value || '';
                    const mainStock = (document.querySelector('input[name="stock"]') || {}).value || '10';

                    const tr = document.createElement('tr');
                    tr.className = 'variation-row';
                    tr.innerHTML = `
                        <td>
                            <input type="hidden" name="variations[${idx}][id]" value="">
                            <input type="text" class="form-control form-control-sm" name="variations[${idx}][name]" placeholder="e.g. 50ml, 100ml, Duo Pack" required autofocus>
                        </td>
                        <td>
                            <input type="text" class="form-control form-control-sm" name="variations[${idx}][sku]" value="${mainSku ? mainSku + '-' : ''}" placeholder="e.g. SR-SKIN-50ML">
                        </td>
                        <td>
                            <input type="number" step="0.01" min="0" class="form-control form-control-sm" name="variations[${idx}][price]" value="${mainPrice}" placeholder="0.00">
                        </td>
                        <td>
                            <input type="number" step="0.01" min="0" class="form-control form-control-sm" name="variations[${idx}][sale_price]" value="${mainSale}" placeholder="Optional">
                        </td>
                        <td>
                            <input type="number" min="0" class="form-control form-control-sm" name="variations[${idx}][stock]" value="${mainStock}">
                        </td>
                        <td class="text-center">
                            <input type="hidden" name="variations[${idx}][is_active]" value="0">
                            <input type="checkbox" class="form-check-input" name="variations[${idx}][is_active]" value="1" checked>
                        </td>
                        <td class="text-center">
                            <button type="button" class="btn btn-sm btn-outline-danger btn-icon" title="Remove" onclick="removeVariationRow(this)">&times;</button>
                        </td>
                    `;
                    tbody.appendChild(tr);
                    tr.querySelector('input[name="variations[' + idx + '][name]"]').focus();
                }

                function removeVariationRow(btn) {
                    const tr = btn.closest('tr');
                    const tbody = document.getElementById('variations-tbody');
                    tr.remove();
                    if (tbody.querySelectorAll('tr.variation-row').length === 0) {
                        const emptyRow = document.getElementById('variations-empty-row');
                        if (emptyRow) {
                            emptyRow.style.display = '';
                        } else {
                            tbody.innerHTML = `
                                <tr id="variations-empty-row">
                                    <td colspan="7" class="text-center text-muted py-4">
                                        <div class="mb-1 text-secondary">No variations added yet. Single product mode active.</div>
                                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="addVariationRow()">
                                            + Add First Variation
                                        </button>
                                    </td>
                                </tr>
                            `;
                        }
                    }
                }
                </script>
                @break

            @default
                <input type="text" class="form-control" id="{{ $id }}" name="{{ $name }}" value="{{ $value }}" @readonly($locked)>
        @endswitch
    @endif

    @if (! empty($field['help']))
        <div class="form-hint">{{ $field['help'] }}</div>
    @endif
</div>
