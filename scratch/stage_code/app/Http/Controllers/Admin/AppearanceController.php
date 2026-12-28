<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class AppearanceController extends Controller
{
    /** Colour settings => [label, storefront CSS variable, default]. */
    public const COLORS = [
        'theme_primary' => ['Primary Color (Rosy Deep)', '--brand', '#B23A5B'],
        'theme_title' => ['Heading Color (Plum)', '--title', '#3B1F2B'],
        'theme_bar' => ['Top Bar & Footer (Plum)', '--bar', '#3B1F2B'],
        'theme_sale' => ['Sale & Offer Color', '--sale', '#B23A5B'],
        'theme_bg' => ['Background (Cream)', '--bg', '#FFF8F4'],
        'theme_ink' => ['Text Color (Plum)', '--ink', '#3B1F2B'],
    ];

    /** Ready-made palettes: name => [primary, heading, bar, sale, background, text]. */
    public const PRESETS = [
        'SkinRosy Signature' => ['#B23A5B', '#3B1F2B', '#3B1F2B', '#B23A5B', '#FFF8F4', '#3B1F2B'],
        'Blush Pink' => ['#B23A5B', '#3B1F2B', '#3B1F2B', '#B23A5B', '#FFF8F4', '#3B1F2B'],
        'Fresh Green' => ['#17622D', '#0F5228', '#1C4A2A', '#C8243A', '#FFFEFC', '#1C1F1D'],
        'K-Beauty Pink' => ['#D63F7A', '#8E1F4E', '#7A1C44', '#E0285A', '#FFFBFC', '#2A1A22'],
        'Korean Blue' => ['#1F5FBF', '#123E80', '#163A6B', '#D93A3A', '#FCFDFF', '#16202E'],
        'Lavender' => ['#7A55C2', '#4E3191', '#45307A', '#D6406A', '#FDFCFF', '#221B2E'],
        'Neutral Beige' => ['#8A6A4A', '#5E4430', '#4F3B2B', '#B4472F', '#FFFDF9', '#2B231C'],
    ];

    /** Google Fonts offered for body and headings. */
    public const FONTS = ['Inter', 'Poppins', 'Manrope', 'Plus Jakarta Sans', 'DM Sans', 'Outfit', 'Nunito Sans'];

    public const WEIGHTS = ['600' => 'Semi Bold', '700' => 'Bold', '800' => 'Extra Bold'];

    public const RADII = ['0' => 'Square', '4' => 'Sharp', '8' => 'Soft', '14' => 'Rounded'];

    public function edit()
    {
        return view('admin.appearance.edit');
    }

    public function update(Request $request)
    {
        $rules = [
            'theme_font' => 'required|in:'.implode(',', self::FONTS),
            'theme_heading_font' => 'required|in:'.implode(',', self::FONTS),
            'theme_heading_weight' => 'required|in:'.implode(',', array_keys(self::WEIGHTS)),
            'theme_radius' => 'required|in:'.implode(',', array_keys(self::RADII)),
            'custom_css' => 'nullable|string|max:20000',
        ];
        foreach (array_keys(self::COLORS) as $key) {
            $rules[$key] = ['required', 'regex:/^#[0-9a-fA-F]{6}$/'];
        }
        $data = $request->validate($rules, ['regex' => 'Use a colour like #17622D.']);
        // Custom CSS goes inside a <style> tag: anything that could close it or start markup is removed.
        $data['custom_css'] = trim(preg_replace('/<\/?\s*(style|script)[^>]*>|<|>/i', '', (string) ($data['custom_css'] ?? '')));

        foreach ($data as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => str_starts_with((string) $value, '#') ? strtoupper((string) $value) : (string) $value]);
        }
        Cache::forget('site_settings');

        return back()->with('success', 'Website look saved. Changes are live.');
    }

    public function reset()
    {
        Setting::whereIn('key', array_merge(array_keys(self::COLORS), ['theme_font', 'theme_heading_font', 'theme_heading_weight', 'theme_radius']))->delete();
        Cache::forget('site_settings');

        return back()->with('success', 'Colours, fonts and corners are back to the original Skin Rosy look.');
    }

    /** CSS variables for the storefront, only for values that differ from the built-in theme. */
    public static function storefrontCss(): string
    {
        $vars = [];
        foreach (self::COLORS as $key => [, $var, $default]) {
            $v = setting($key);
            if ($v && preg_match('/^#[0-9A-Fa-f]{6}$/', $v) && strcasecmp($v, $default) !== 0) {
                $vars[] = "$var:$v";
                if ($var === '--brand') {
                    $vars[] = '--brand-2:'.self::shade($v, -0.18);
                    $vars[] = '--brand-3:'.self::shade($v, 0.12);
                }
            }
        }
        $font = setting('theme_font');
        if ($font && $font !== 'Inter' && in_array($font, self::FONTS, true)) {
            $vars[] = "--sans:\"$font\",system-ui,-apple-system,\"Segoe UI\",\"Hind Siliguri\",sans-serif";
        }
        $heading = setting('theme_heading_font');
        if ($heading && $heading !== 'Plus Jakarta Sans' && in_array($heading, self::FONTS, true)) {
            $vars[] = "--serif:\"$heading\",system-ui,\"Hind Siliguri\",sans-serif";
        }
        $radius = setting('theme_radius');
        if ($radius !== null && $radius !== '' && array_key_exists($radius, self::RADII) && $radius !== '0') {
            $r = (int) $radius;
            $vars[] = '--r-sm:'.max(2, $r - 4).'px';
            $vars[] = '--r:'.max(2, $r - 2).'px';
            $vars[] = '--r-lg:'.$r.'px';
            $vars[] = '--r-xl:'.($r + 2).'px';
        }
        $css = $vars ? ':root{'.implode(';', $vars).'}' : '';
        $weight = setting('theme_heading_weight');
        if ($weight && array_key_exists($weight, self::WEIGHTS) && $weight !== '700') {
            $css .= "h1,h2,h3,.sec-title,.hero-title{font-weight:$weight}";
        }

        return $css.(string) setting('custom_css');
    }

    /** Extra Google Fonts the chosen theme needs beyond the built-in ones. */
    public static function storefrontFonts(): array
    {
        return collect([setting('theme_font'), setting('theme_heading_font')])
            ->filter(fn ($f) => $f && in_array($f, self::FONTS, true) && ! in_array($f, ['Inter', 'Plus Jakarta Sans'], true))
            ->unique()->values()->all();
    }

    /**
     * Admin panel colours follow the storefront primary colour. Dark mode gets a lighter tint
     * of it for links and text so contrast still passes on the dark surface.
     */
    public static function adminCss(): string
    {
        $primary = setting('theme_primary');
        $primary = $primary && preg_match('/^#[0-9A-Fa-f]{6}$/', $primary) ? strtoupper($primary) : self::COLORS['theme_primary'][2];
        $rgb = implode(',', array_map('hexdec', str_split(ltrim($primary, '#'), 2)));
        $light = self::shade($primary, 0.35);
        $lightRgb = implode(',', array_map('hexdec', str_split(ltrim($light, '#'), 2)));

        return ":root{--tblr-primary:$primary;--tblr-primary-rgb:$rgb;--tblr-primary-darken:".self::shade($primary, -0.15)
            .';--admin-primary-dark:'.self::shade($primary, -0.18).';--admin-side:'.self::shade($primary, -0.62)
            .";--tblr-link-color:$primary;--tblr-link-color-rgb:$rgb}"
            ."[data-bs-theme=dark]{--tblr-link-color:$light;--tblr-link-color-rgb:$lightRgb;--admin-side:#161216}";
    }

    protected static function shade(string $hex, float $amount): string
    {
        $rgb = array_map(fn ($c) => hexdec($c), str_split(ltrim($hex, '#'), 2));
        $rgb = array_map(fn ($c) => (int) round($amount < 0 ? $c * (1 + $amount) : $c + (255 - $c) * $amount), $rgb);

        return sprintf('#%02X%02X%02X', ...$rgb);
    }
}
