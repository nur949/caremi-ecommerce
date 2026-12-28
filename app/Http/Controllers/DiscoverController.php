<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Concern;
use App\Models\Ingredient;
use App\Models\Product;
use App\Models\Reel;
use Illuminate\Http\Request;

class DiscoverController extends Controller
{
    public function brands()
    {
        $brands = Brand::active()->withCount(['products' => fn ($q) => $q->active()])->get();

        return view('site.brands', [
            'groups' => $brands->groupBy(fn ($b) => ctype_alpha($l = mb_strtoupper(mb_substr($b->name, 0, 1))) ? $l : '#')->sortKeys(),
            'count' => $brands->count(),
        ]);
    }

    public function concerns()
    {
        return view('site.concerns', [
            'concerns' => Concern::active()->withCount(['products' => fn ($q) => $q->active()])->get(),
        ]);
    }

    public function ingredients()
    {
        return view('site.ingredients', [
            'ingredients' => Ingredient::active()->withCount(['products' => fn ($q) => $q->active()])->get(),
        ]);
    }

    public function reels(Request $request)
    {
        $tag = array_key_exists($request->get('tag'), Reel::TAGS) ? $request->get('tag') : null;
        $reels = Reel::active()->when($tag, fn ($q) => $q->where('tag', $tag))
            ->with('product:id,name,slug,image,price,sale_price,variants,brand,stock')->get();

        return view('site.reels', [
            'reels' => $reels,
            'tag' => $tag,
            'tags' => array_intersect_key(Reel::TAGS, array_flip(Reel::active()->distinct()->pluck('tag')->all())),
        ]);
    }

    /** Counts a play once per reel per visit (the page sends it on first play). */
    /** Popup for a reel: the clip beside its product, loaded by the quick view modal. */
    public function reelQuick(Reel $reel)
    {
        abort_unless($reel->is_active && ($reel->video || $reel->youtube_url) && $reel->product_id, 404);
        $product = Product::active()->whereKey($reel->product_id)->with(['images', 'brandModel'])->firstOrFail();

        return view('site.partials.reel-quick', compact('reel', 'product'));
    }

    public function reelPlay(Request $request, Reel $reel)
    {
        $seen = (array) $request->session()->get('reels_played', []);
        if (! in_array($reel->id, $seen, true)) {
            $reel->increment('views');
            $request->session()->put('reels_played', array_slice([...$seen, $reel->id], -100));
        }

        return response()->noContent();
    }

    public function journal(Request $request)
    {
        $category = array_key_exists($request->get('category'), Article::CATEGORIES) ? $request->get('category') : null;
        $search = mb_substr(trim((string) $request->get('q')), 0, 60);

        $query = Article::published()
            ->when($category, fn ($q) => $q->where('category', $category))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('title', 'like', '%'.addcslashes($search, '%_\\').'%')->orWhere('excerpt', 'like', '%'.addcslashes($search, '%_\\').'%')));

        $featured = ! $category && $search === '' && ! $request->filled('page')
            ? Article::published()->where('is_featured', true)->first()
            : null;

        return view('site.journal', [
            'featured' => $featured,
            'articles' => $query->when($featured, fn ($q) => $q->whereKeyNot($featured->id))->paginate(9)->withQueryString(),
            'category' => $category,
            'search' => $search,
            'counts' => Article::published()->reorder()->selectRaw('category, COUNT(*) c')->groupBy('category')->pluck('c', 'category'),
            'popular' => Article::published()->reorder()->orderByDesc('views')->take(3)->get(['id', 'title', 'slug', 'image', 'views', 'published_at']),
        ]);
    }

    public function article(string $slug)
    {
        $article = Article::published()->where('slug', $slug)
            ->with(['products' => fn ($q) => $q->active()->with('category:id,name')])
            ->firstOrFail();
        $article->increment('views');

        return view('site.article', [
            'article' => $article,
            'more' => Article::published()->whereKeyNot($article->id)
                ->orderByRaw('category = ? desc', [$article->category])->take(3)->get(),
        ]);
    }

    /**
     * Routine builder: one pick per routine step for the chosen skin type and concern.
     * General product discovery only, not a diagnosis.
     */
    public function routine(Request $request)
    {
        $skin = array_key_exists($request->get('skin'), Product::SKIN_TYPES) ? $request->get('skin') : null;
        $concern = $request->filled('concern') ? Concern::active()->where('slug', $request->get('concern'))->first() : null;
        $categories = Category::whereIn('slug', array_column(ShopController::ROUTINE, 0))->get(['id', 'name', 'slug', 'image'])->keyBy('slug');

        $steps = collect(ShopController::ROUTINE)->map(function ($r, $i) use ($categories, $skin, $concern) {
            $category = $categories[$r[0]] ?? null;
            if (! $category) {
                return null;
            }
            $options = Product::active()->where('category_id', $category->id)->with('category:id,name')
                ->when($skin, fn ($q) => $q->where(fn ($w) => $w->whereJsonContains('skin_types', $skin)->orWhereJsonContains('skin_types', 'all')))
                ->when($concern, fn ($q) => $q->orderByRaw('EXISTS (SELECT 1 FROM concern_product cp WHERE cp.product_id = products.id AND cp.concern_id = ?) DESC', [$concern->id]))
                ->orderByDesc('is_bestseller')->orderBy('sort_order')->take(3)->get();

            return ['n' => $i + 1, 'step' => $r[1], 'text' => $r[2], 'category' => $category, 'options' => $options];
        })->filter()->values();

        return view('site.routine', [
            'steps' => $steps,
            'skin' => $skin,
            'concern' => $concern,
            'concerns' => Concern::active()->get(['id', 'name', 'slug']),
            'skinTypes' => Product::SKIN_TYPES,
        ]);
    }
}
