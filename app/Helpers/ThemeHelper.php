<?php

use Illuminate\Support\Facades\File;
use App\Models\Menu;
use App\Models\MenuItem;

/**
 * Get theme instance
 *
 * @return \App\Themes\Core\Theme
 */
if (!function_exists('theme')) {
    function theme() {
        return app('theme');
    }
}

/**
 * Get theme translation
 *
 * @param string $key
 * @param array $replace
 * @return string
 */
if (!function_exists('theme_trans')) {
    function theme_trans($key, $replace = []) {
        $theme = app('theme');
        $themePath = $theme->getThemePath($theme->current());
        $langPath = $themePath . '/lang';
        
        if (File::exists($langPath)) {
            $locale = app()->getLocale();
            $fallbackLocale = config('app.fallback_locale');
            
            $localePath = $langPath . '/' . $locale . '.php';
            $fallbackPath = $langPath . '/' . $fallbackLocale . '.php';
            
            if (File::exists($localePath)) {
                $translations = require $localePath;
                if (isset($translations[$key])) {
                    return strtr($translations[$key], $replace);
                }
            }
            
            if (File::exists($fallbackPath)) {
                $translations = require $fallbackPath;
                if (isset($translations[$key])) {
                    return strtr($translations[$key], $replace);
                }
            }
        }
        
        return $key;
    }
}

/**
 * Generate theme breadcrumbs
 *
 * @return string
 */
if (!function_exists('theme_breadcrumbs')) {
    function theme_breadcrumbs() {
        $theme = app('theme');
        $breadcrumbs = $theme->getBreadcrumbs();
        
        if (empty($breadcrumbs)) {
            return '';
        }
        
        $output = '<nav aria-label="breadcrumb"><ol class="breadcrumb">';
        
        foreach ($breadcrumbs as $index => $breadcrumb) {
            if ($index === count($breadcrumbs) - 1) {
                $output .= '<li class="breadcrumb-item active" aria-current="page">' . $breadcrumb['label'] . '</li>';
            } else {
                $output .= '<li class="breadcrumb-item"><a href="' . $breadcrumb['url'] . '">' . $breadcrumb['label'] . '</a></li>';
            }
        }
        
        $output .= '</ol></nav>';
        
        return $output;
    }
}

/**
 * Get theme content
 *
 * @param string $key
 * @param mixed $default
 * @return mixed
 */
if (!function_exists('theme_content')) {
    function theme_content($key, $default = null) {
        $theme = app('theme');
        $content = $theme->getContent($key);
        
        return $content ? $content : $default;
    }
}

/**
 * Display a navigation menu
 *
 * @param string|array $args Menu location or arguments
 * @return string HTML menu
 */
if (!function_exists('wp_nav_menu')) {
    function wp_nav_menu($args = []) {
        // Normalize arguments
        $defaults = [
            'theme_location' => '',
            'menu' => '',
            'container' => 'ul',
            'container_class' => '',
            'container_id' => '',
            'menu_class' => '',
            'menu_id' => '',
            'echo' => true,
            'fallback_cb' => '',
            'before' => '',
            'after' => '',
            'link_before' => '',
            'link_after' => '',
            'items_wrap' => '<ul id="%1$s" class="%2$s">%3$s</ul>',
            'depth' => 0,
            'walker' => null,
        ];

        if (is_string($args)) {
            $args = ['theme_location' => $args];
        }

        $args = array_merge($defaults, $args);
        
        // Find the menu
        $menu = null;
        
        // If a theme location is specified
        if (!empty($args['theme_location'])) {
            $menu = Menu::where('location', $args['theme_location'])
                  ->where('status', 1)
                  ->first();
        }
        
        // If a specific menu is specified by name or ID
        if (!$menu && !empty($args['menu'])) {
            if (is_numeric($args['menu'])) {
                $menu = Menu::where('id', $args['menu'])
                      ->where('status', 1)
                      ->first();
            } else {
                $menu = Menu::where('name', $args['menu'])
                      ->orWhere('slug', $args['menu'])
                      ->where('status', 1)
                      ->first();
            }
        }
        
        // If no menu was found
        if (!$menu) {
            if (is_callable($args['fallback_cb'])) {
                return call_user_func($args['fallback_cb'], $args);
            }
            return '';
        }
        
        // Build menu items
        $menu_items = $menu->activeRootItems()->with(['activeChildren'])->get();
        
        // Generate menu HTML
        $items_output = '';

        // "Акции" link: added automatically unless the menu already has it
        $add_akcii = $args['theme_location'] === 'primary_menu'
            && !$menu_items->contains(fn ($i) => stripos((string) $i->url, 'akcii') !== false);

        // Primary menu order: Санатории | Направления лечения | Акции | Блоги | FAQ | О нас | Контакты
        if ($args['theme_location'] === 'primary_menu') {
            $items_output .= render_sanatorium_nav_items($args);
            // "Экскурсии" is not in the header (on request): it lives on the home page (features strip + section)
            if ($add_akcii) {
                $items_output .= render_akcii_menu_item($args);
            }
            $menu_items = $menu_items->values()->sortBy(function ($i, $idx) {
                $path = strtolower(rtrim((string) parse_url((string) $i->url, PHP_URL_PATH), '/'));
                $rank = 100;
                if (str_contains($path, 'akcii')) $rank = 3;
                elseif (preg_match('#/blogs?$#', $path)) $rank = 4;
                elseif (str_ends_with($path, '/faq')) $rank = 5;
                elseif (preg_match('#/about#', $path)) $rank = 6;
                elseif (preg_match('#/contact#', $path)) $rank = 7;
                return $rank * 1000 + $idx;
            })->values();
        }

        foreach ($menu_items as $item) {
            $items_output .= render_menu_item($item, $args);
        }
        
        // Wrap the menu items
        $menu_id = $args['menu_id'] ? $args['menu_id'] : 'menu-' . $menu->slug;
        $menu_class = $args['menu_class'] ? $args['menu_class'] : 'menu-' . $menu->slug . '-container';
        
        $output = sprintf(
            $args['items_wrap'],
            esc_attr($menu_id),
            esc_attr($menu_class),
            $items_output
        );
        
        // if ($args['echo']) {
        //     echo $output;
        // }
        
        return $output;
    }
}

/**
 * Daxili (öz saytımızın) URL-ə cari dil prefiksini (/ru, /az, ...) əlavə edir.
 *
 * Menyu elementlərinin URL-i DB-də prefiksiz saxlanılır (məs. /blogs).
 * SetLocaleFromUrl middleware yalnız URL-də prefix olduqda forceRootUrl qurur;
 * prefiksiz URL-ə düşən kimi bütün route()/url() linkləri prefiksini itirir.
 * Ona görə menyu linklərinə prefiksi burada əl ilə əlavə edirik ki, istifadəçi
 * naviqasiya zamanı seçdiyi dildən "düşməsin".
 *
 * Xarici linklər, mailto:/tel:/javascript:, anchor (#) və admin/agency
 * URL-ləri olduğu kimi saxlanılır.
 *
 * @param string|null $url
 * @return string
 */
if (!function_exists('localize_front_url')) {
    function localize_front_url($url) {
        $url = trim((string) ($url ?? ''));

        if ($url === '' || $url === '#') {
            return $url === '' ? '#' : $url;
        }

        // Xüsusi sxemlər və anchor → toxunmuruq
        if (preg_match('~^(mailto:|tel:|javascript:|data:|#)~i', $url)) {
            return $url;
        }

        $parts = parse_url($url);

        // Xarici host → olduğu kimi
        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);
        $reqHost = request()->getHost();
        if (!empty($parts['host']) && !in_array($parts['host'], array_filter([$appHost, $reqHost]), true)) {
            return $url;
        }

        $path = $parts['path'] ?? '/';
        if ($path === '') {
            $path = '/';
        }
        if ($path[0] !== '/') {
            $path = '/' . $path;
        }
        $query = isset($parts['query']) ? '?' . $parts['query'] : '';
        $fragment = isset($parts['fragment']) ? '#' . $parts['fragment'] : '';

        // Mövcud dil kodları
        $codes = array_keys(config('site_languages', []));
        if (empty($codes)) {
            $codes = ['ru', 'az'];
        }
        $pattern = implode('|', array_map('preg_quote', $codes));

        // Əvvəlcədən mövcud dil prefiksini təmizlə (təkrar prefiks olmasın: /ru/ru/...)
        $cleanPath = preg_replace('#^/(' . $pattern . ')(?=/|$)#', '', $path);
        if ($cleanPath === '' || $cleanPath === null) {
            $cleanPath = '/';
        }

        // Admin/agency həmişə prefiksiz qalır
        if (preg_match('#^/(admin|agency)(/|$)#', $cleanPath)) {
            return $cleanPath . $query . $fragment;
        }

        // Cari dil (URL prefiksi) — SetLocaleFromUrl tərəfindən təyin olunur
        $lang = request()->attributes->get('display_lang');
        if (!$lang || !in_array($lang, $codes, true)) {
            $lang = $codes[0] ?? 'ru';
        }

        $prefixed = '/' . $lang . ($cleanPath === '/' ? '' : $cleanPath);

        return $prefixed . $query . $fragment;
    }
}

/**
 * Built-in "Санатории" and "Направления лечения" dropdowns (first two items of the primary menu)
 */
if (!function_exists('render_sanatorium_nav_items')) {
    function render_sanatorium_nav_items($args) {
        $lang = request()->attributes->get('display_lang') ?: app()->getLocale();
        $ru = $lang === 'ru';
        $path = '/' . trim(request()->getPathInfo(), '/');
        $isList = preg_match('#^/sanatoriyi/?$#', $path) === 1;
        $hasDisease = request()->query('disease') !== null && request()->query('disease') !== '';
        $onDiseases = $hasDisease || preg_match('#^/(diseases|bolezni|napravleniya-lecheniya)(/|$)#', $path) === 1;

        // Sanatoriums with their resort (region) and country
        $sanatoriums = \Illuminate\Support\Facades\Cache::remember('nav_sanatoriums_v3_' . app()->getLocale(), 600, function () {
            return \Modules\TourBooking\App\Models\Service::where('status', true)
                ->with(['translation', 'destination:id,name,country,slug'])
                ->get()
                ->map(function ($s) {
                    $d = $s->destination;
                    $parts = preg_split('/\s+[-–—|]\s+|\s*\|\s*/u', trim(preg_replace('/\s+/u', ' ', (string) ($d->name ?? ''))));
                    $country = \App\Services\CompanyFacts::countryName((string) (($d->country ?? '') ?: ($d->name ?? '')));

                    return [
                        'title' => trim((string) ($s->translation->title ?? '')) ?: (string) $s->title,
                        'slug' => $s->slug,
                        'stars' => (int) ($s->stars ?? 0),
                        'rank' => sanatoriumPriorityRank($s),
                        'region' => trim((string) ($parts[0] ?? '')),
                        'region_slug' => (string) ($d->slug ?? ''),
                        'country' => $country,
                        'country_text' => trim(($d->country ?? '') . ' ' . ($d->name ?? '')),
                    ];
                })
                ->filter(fn ($s) => $s['title'] !== '' && !empty($s['slug']))
                ->values()
                ->all();
        });
        $onSanatorium = $isList && !$hasDisease;
        foreach ($sanatoriums as $s) {
            if (str_ends_with($path, '/' . $s['slug'])) { $onSanatorium = true; break; }
        }

        // 20.12.2026: grouped by country → resort; priority country (admin «Приоритетная страна», default Грузия) first
        $children = [['title' => $ru ? 'Все санатории Грузии' : 'All sanatoriums in Georgia', 'url' => georgiaHubUrl(), 'all' => true]];
        $children[] = ['title' => $ru ? 'Все санатории' : 'All sanatoriums', 'url' => '/sanatoriyi', 'all' => true];
        $children[] = ['divider' => true];
        $emptySlugs = [];
        foreach (nav_sanatorium_groups($sanatoriums) as $country => $regions) {
            $isGeorgia = \App\Support\GeorgiaInfo::isGeorgianText($country);
            $children[] = [
                'group' => 'country',
                'title' => ($isGeorgia ? '🇬🇪 ' : (preg_match('/азерб|azerb/iu', $country) ? '🇦🇿 ' : '')) . $country,
                'url' => $isGeorgia ? georgiaHubUrl() : '/sanatoriyi?country=' . rawurlencode($country),
            ];
            if ($isGeorgia) {
                // New Georgian resorts without sanatoriums yet (Admin «🇬🇪 Каталог Грузии» → «Новый курорт») — listed too
                foreach (nav_empty_georgian_resorts() as $er) {
                    if (! isset($regions[$er['region']])) {
                        $regions[$er['region']] = [];
                        $emptySlugs[$er['region']] = $er['slug'];
                    }
                }
                uksort($regions, fn ($a, $b) => strcmp(mb_strtolower($a), mb_strtolower($b)));
            }
            foreach ($regions as $region => $items) {
                $regionSlug = $items[0]['region_slug'] ?? ($emptySlugs[$region] ?? '');
                $children[] = [
                    'group' => 'region',
                    'title' => $region,
                    'url' => $regionSlug !== '' ? route('front.tourbooking.hotels.destination', ['slug' => $regionSlug], false) : '/sanatoriyi',
                ];
                foreach ($items as $s) {
                    $children[] = ['title' => $s['title'], 'stars' => (int) ($s['stars'] ?? 0), 'url' => route('front.tourbooking.services.show', ['slug' => $s['slug']], false)];
                }
            }
        }

        $diseases = $ru ? [
            'sustavy' => 'Заболевания суставов (артрит, артроз, подагра)',
            'kozha' => 'Кожные заболевания (псориаз, экзема, нейродермит)',
            'nevrologiya' => 'Неврологические заболевания',
            'ginekologiya' => 'Гинекологические заболевания',
            'urologiya' => 'Урологические заболевания',
            'zhkt' => 'Заболевания ЖКТ',
            'diabet' => 'Диабет и эндокринология',
        ] : [
            'sustavy' => 'Joint diseases (arthritis, arthrosis, gout)',
            'kozha' => 'Skin diseases (psoriasis, eczema, neurodermatitis)',
            'nevrologiya' => 'Neurological diseases',
            'ginekologiya' => 'Gynecological diseases',
            'urologiya' => 'Urological diseases',
            'zhkt' => 'Digestive diseases',
            'diabet' => 'Diabetes and endocrinology',
        ];
        $dChildren = [['title' => $ru ? 'Все направления' : 'All directions', 'url' => '/napravleniya-lecheniya', 'all' => true], ['divider' => true]];
        foreach ($diseases as $slug => $label) {
            $dChildren[] = ['title' => $label, 'url' => '/sanatoriyi?disease=' . $slug];
        }

        return render_nav_dropdown($ru ? 'Санатории' : 'Sanatoriums', '/sanatoriyi', $children, $onSanatorium, 'nav-sanatoriums', true)
            . render_nav_dropdown($ru ? 'Направления лечения' : 'Treatment directions', '/napravleniya-lecheniya', $dChildren, $onDiseases, 'nav-treatments', false);
    }
}

/**
 * Active Georgian resorts (destinations) that have no active sanatorium yet: [['region' => 'Абастумани', 'slug' => 'abastumani-gruziya'], …].
 */
if (!function_exists('nav_empty_georgian_resorts')) {
    function nav_empty_georgian_resorts(): array
    {
        return \Illuminate\Support\Facades\Cache::remember('nav_ge_empty_resorts', 600, function () {
            try {
                $withServices = \Modules\TourBooking\App\Models\Service::where('status', true)->whereNotNull('destination_id')->distinct()->pluck('destination_id')->all();

                return \Modules\TourBooking\App\Models\Destination::where('status', true)
                    ->whereNotIn('id', $withServices)
                    ->get(['id', 'name', 'country', 'slug'])
                    ->filter(fn ($d) => \App\Support\GeorgiaInfo::isGeorgianText(trim(($d->country ?? '') . ' ' . ($d->name ?? ''))) && ! empty($d->slug))
                    ->map(fn ($d) => [
                        'region' => trim((string) (preg_split('/\s+[-–—|]\s+|\s*\|\s*/u', trim((string) $d->name))[0] ?? $d->name)),
                        'slug' => (string) $d->slug,
                    ])
                    ->filter(fn ($r) => $r['region'] !== '')
                    ->values()
                    ->all();
            } catch (\Throwable $e) {
                return [];
            }
        });
    }
}

/**
 * «Санатории» menu groups: [country => [resort => [sanatorium, …]]].
 * Countries: priority country first (admin «Приоритетная страна»), then A→Z.
 * Resorts: Georgian A→Z (Боржоми, Саирме, Цхалтубо); Azerbaijani Нафталан, Баку, Лянкяран first; others A→Z.
 * Sanatoriums: promoted ones (prioritySanatoriumSlugs) first, then A→Z.
 */
if (!function_exists('nav_sanatorium_groups')) {
    function nav_sanatorium_groups(array $sanatoriums): array
    {
        $regionOrder = ['нафталан' => 1, 'баку' => 2, 'ленкорань' => 3, 'лянкяран' => 3, 'лянкаран' => 3];
        $groups = [];
        foreach ($sanatoriums as $s) {
            $country = $s['country'] !== '' ? $s['country'] : '—';
            $groups[$country][$s['region'] !== '' ? $s['region'] : $country][] = $s;
        }
        uksort($groups, function ($a, $b) use ($groups) {
            $pa = isPriorityCountryText($a) ? 0 : 1;
            $pb = isPriorityCountryText($b) ? 0 : 1;

            return $pa <=> $pb ?: strcmp(mb_strtolower($a), mb_strtolower($b));
        });
        foreach ($groups as $country => &$regions) {
            uksort($regions, function ($a, $b) use ($regionOrder) {
                $ra = $regionOrder[mb_strtolower($a)] ?? 99;
                $rb = $regionOrder[mb_strtolower($b)] ?? 99;

                return $ra <=> $rb ?: strcmp(mb_strtolower($a), mb_strtolower($b));
            });
            foreach ($regions as &$items) {
                usort($items, fn ($x, $y) => $x['rank'] <=> $y['rank'] ?: strcmp(mb_strtolower($x['title']), mb_strtolower($y['title'])));
            }
            unset($items);
        }
        unset($regions);

        return $groups;
    }
}

/**
 * Dropdown label: short readable name + grey sub-line.
 * "Санаторий Park Naftalan (Spa Hotel Park Naftalan)" → ["Park Naftalan", "Spa Hotel Park Naftalan"]
 * "Ensana Sairme North 5★ — новый санаторий в Саирме, Грузия" → ["Ensana Sairme North 5★", "новый санаторий в Саирме, Грузия"]
 */
if (!function_exists('nav_dropdown_label')) {
    function nav_dropdown_label($title) {
        $t = trim(preg_replace('/\s+/u', ' ', (string) $title));
        $sub = '';
        if (preg_match('/^(.+?)\s+[—–-]\s+(.+)$/u', $t, $m)) {
            $t = $m[1];
            $sub = $m[2];
        }
        if (preg_match('/^(.*?)\s*\(([^)]+)\)\s*(.*)$/u', $t, $m)) {
            $t = trim($m[1] . ' ' . $m[3]);
            $sub = $sub !== '' ? $sub : trim($m[2]);
        }
        $t = preg_replace('/^(Санаторий|Спа-отель|Sanatorium)\s+/u', '', $t);
        $t = trim(preg_replace('/\s+20\d\d$/u', '', $t));
        return [$t !== '' ? $t : (string) $title, $sub];
    }
}

if (!function_exists('render_nav_dropdown')) {
    function render_nav_dropdown($title, $url, array $children, $active, $cssClass, $scroll) {
        $out = '<li class="menu-item-has-children nav-sanatorium-dropdown ' . $cssClass . ($active ? ' current-menu-item active' : '') . '" role="none">';
        $out .= '<a href="' . esc_attr(localize_front_url($url)) . '" role="menuitem" aria-haspopup="true" aria-expanded="false">' . esc_attr($title) . '</a>';
        $out .= '<ul class="sub-menu' . ($scroll ? ' sub-menu-scroll' : '') . '" role="menu">';
        foreach ($children as $c) {
            if (!empty($c['divider'])) {
                $out .= '<li class="nav-divider" role="separator"></li>';
                continue;
            }
            if (!empty($c['group'])) {
                $out .= '<li role="none" class="nav-dd__' . $c['group'] . '"><a role="menuitem" href="' . esc_attr(localize_front_url($c['url'])) . '"><span class="nav-dd__t">' . e($c['title']) . '</span></a></li>';
                continue;
            }
            [$main, $sub] = nav_dropdown_label($c['title']);
            // 25.12.2026: hotel class from admin «stars» field when the title has no ★ (e.g. Borjomi Likani 5★)
            $stars = (int) ($c['stars'] ?? 0);
            if ($stars > 0 && ! str_contains($main, '★')) {
                $main .= ' ' . $stars . '★';
            }
            $label = '<span class="nav-dd__t">' . e($main) . '</span>' . ($sub !== '' ? '<span class="nav-dd__s">' . e($sub) . '</span>' : '');
            $out .= '<li role="none"' . (!empty($c['all']) ? ' class="nav-dd__all"' : '') . '><a role="menuitem" href="' . esc_attr(localize_front_url($c['url'])) . '" title="' . e($c['title']) . '">' . $label . '</a></li>';
        }
        return $out . '</ul></li>';
    }
}

/**
 * Render the built-in "Акции" (promotions) menu item
 */
if (!function_exists('render_akcii_menu_item')) {
    function render_akcii_menu_item($args) {
        $item = new MenuItem([
            'title' => (request()->attributes->get('display_lang') ?: app()->getLocale()) === 'ru' ? 'Акции' : 'Promotions',
            'url' => '/akcii',
        ]);

        return render_menu_item($item, $args);
    }
}

/**
 * Render a menu item and its children
 *
 * @param MenuItem $item
 * @param array $args
 * @param int $depth
 * @return string
 */
if (!function_exists('render_menu_item')) {
    function render_menu_item($item, $args, $depth = 0) {
        $has_children = $item->hasActiveChildren();
        $item_classes = [];
        
        // Add classes for items with children
        if ($has_children) {
            $item_classes[] = 'menu-item-has-children';
            // if ($depth == 0) {
            //     $item_classes[] = 'dropdown';
            // } else {
            //     $item_classes[] = 'dropend';
            // }
        }
        
        // Custom CSS classes from the item
        if ($item->css_class) {
            $item_classes = array_merge($item_classes, explode(' ', $item->css_class));
        }
        
        // Current page detection (simple version)
        $current_url = url()->current();
        // request path-i prefiksiz gəlir (SetLocaleFromUrl REQUEST_URI-ni təmizləyir)
        $current_path = '/' . trim(request()->getPathInfo(), '/');
        $item_path = $item->url ? '/' . trim((string) parse_url($item->url, PHP_URL_PATH), '/') : null;
        if ($item->url && (
            $current_url == $item->url
            || $current_url == url($item->url)
            || ($item_path !== null && $current_path === $item_path)
        )) {
            $item_classes[] = 'current-menu-item';
            $item_classes[] = 'active';
        }
        
        $item_class_string = !empty($item_classes) ? ' class="' . esc_attr(implode(' ', $item_classes)) . '"' : '';
        
        // Build the menu item
        $item_output = '<li' . $item_class_string . '>';
        
        // Link attributes — daxili URL-ə cari dil prefiksini əlavə et (/ru, /az, ...)
        $atts = [
            'href' => !empty($item->url) ? localize_front_url($item->url) : '#',
            'target' => !empty($item->target) ? $item->target : '',
            // 'class' => $has_children && $depth == 0 ? 'nav-link dropdown-toggle' : 'nav-link',
        ];
        
        if ($has_children && $depth == 0) {
            $atts['data-bs-toggle'] = 'dropdown';
            $atts['aria-expanded'] = 'false';
        }
        
        // Build the link element
        $attributes = '';
        foreach ($atts as $key => $value) {
            if (!empty($value)) {
                $attributes .= ' ' . $key . '="' . esc_attr($value) . '"';
            }
        }
        
        $itemTitle = (string) $item->title;
        // Menu titles are shared by all languages; the FAQ item is stored as "Faq".
        if (strcasecmp(trim($itemTitle), 'faq') === 0
            && (request()->attributes->get('display_lang') ?: app()->getLocale()) === 'ru') {
            $itemTitle = 'Вопросы'; // short: the header row has no room for «Вопросы и ответы»
        }
        $title = $args['link_before'] . $itemTitle . $args['link_after'];
        $item_output .= $args['before'] . '<a' . $attributes . '>';
        
        // Add icon if exists
        if (!empty($item->icon_class)) {
            $item_output .= '<i class="' . esc_attr($item->icon_class) . '"></i> ';
        }
        
        $item_output .= $title . '</a>' . $args['after'];
        
        // If this item has children, append a submenu
        if ($has_children) {
            $sub_menu_classes = $depth == 0 ? 'sub-menu' : 'sub-menu';
            $item_output .= '<ul class="' . $sub_menu_classes . '">';
            
            $child_args = $args;
            $child_args['menu_class'] = 'sub-menu';
            
            foreach ($item->activeChildren as $child) {
                $item_output .= render_menu_item($child, $child_args, $depth + 1);
            }
            
            $item_output .= '</ul>';
        }
        
        $item_output .= '</li>';
        
        return $item_output;
    }
}

/**
 * Escape an HTML attribute
 */
if (!function_exists('esc_attr')) {
    function esc_attr($text) {
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }
}

/**
 * Get all registered menu locations for the current theme
 *
 * @return array Menu locations
 */
if (!function_exists('get_registered_nav_menus')) {
    function get_registered_nav_menus() {
        $theme = app('theme');
        $themeInfo = $theme->loadThemeInfo($theme->current());
        
        return $themeInfo['menu_locations'] ?? [];
    }
}

/**
 * Check if a menu location has a menu assigned
 *
 * @param string $location Menu location identifier
 * @return bool
 */
if (!function_exists('has_nav_menu')) {
    function has_nav_menu($location) {
        return Menu::where('location', $location)
              ->where('status', 1)
              ->exists();
    }
} 