<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Look;
use App\Models\Page;
use App\Models\Slider;
use Illuminate\Http\Request;

class ContentController extends Controller
{
    public const TABS = [
        'sliders' => ['Sliders', 'image'],
        'banners' => ['Banners', 'grid'],
        'looks' => ['Shop the Look', 'eye'],
        'pages' => ['Pages & Content', 'file-text'],
        'sections' => ['Sections (Homepage)', 'layers'],
    ];

    public function index(Request $request)
    {
        $tab = array_key_exists($request->query('tab'), self::TABS) ? $request->query('tab') : 'sliders';

        return view('admin.content.index', [
            'tab' => $tab,
            'items' => match ($tab) {
                'sliders' => Slider::orderBy('sort_order')->orderBy('id')->get(),
                'banners' => Banner::orderBy('sort_order')->orderBy('id')->get(),
                'looks' => Look::orderBy('sort_order')->orderBy('id')->get(),
                default => collect(),
            },
            'pages' => Page::orderBy('title')->get(['id', 'title', 'slug', 'is_active', 'updated_at']),
            'sections' => collect(config('settings.home.sections'))->map(fn ($s) => $s['label']),
        ]);
    }
}
