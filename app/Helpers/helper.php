<?php

use App\Models\Frontend;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Modules\Currency\App\Models\Currency;
use Modules\GlobalSetting\App\Models\GlobalSetting;
use Modules\Language\App\Models\Language;
use Modules\TourBooking\App\Models\Destination;
use Modules\TourBooking\App\Models\Service;
use Modules\TourBooking\App\Models\ServiceType;

function admin_lang()
{
    return 'en';
}

function front_lang()
{
    return Session::get('front_lang');
}


function html_decode($text)
{
    $decode_text = htmlspecialchars_decode($text, ENT_QUOTES);
    return $decode_text;
}


function currency($amount)
{
    // 1. Əvvəlcə session-dan istifadəçinin seçdiyi valyutanı yoxla
    $sessionCurrency = Session::get('currency');

    if ($sessionCurrency) {
        // İstifadəçi valyuta seçib — session-dakı məlumatı istifadə et
        $currency_icon     = $sessionCurrency['currency_icon'];
        $currency_code     = $sessionCurrency['currency_code'];
        $currency_rate     = $sessionCurrency['currency_rate'];
        $currency_position = $sessionCurrency['currency_position'];
    } else {
        // İstifadəçi hələ valyuta seçməyib — default valyutanı istifadə et
        $defaultCurrency = Currency::where('is_default', 'yes')->first();

        $currency_icon     = $defaultCurrency?->currency_icon ?? '$';
        $currency_code     = $defaultCurrency?->currency_code ?? 'USD';
        $currency_rate     = $defaultCurrency?->currency_rate ?? 1;
        $currency_position = $defaultCurrency?->currency_position ?? 'before_price';

        // Default valyutanı session-a yaz ki, hər dəfə DB sorğusu getməsin
        Session::put('currency', [
            'currency_icon'     => $currency_icon,
            'currency_code'     => $currency_code,
            'currency_rate'     => $currency_rate,
            'currency_position' => $currency_position,
        ]);
    }

    // 2. Qiyməti seçilmiş valyutanın kursuna çevir
    $amount = $amount * $currency_rate;
    $amount = number_format($amount, 2, '.', ',');

    // 3. Valyuta ikonunun mövqeyinə görə formatla
    if ($currency_position == 'before_price') {
        $amount = $currency_icon . $amount;
    } elseif ($currency_position == 'before_price_with_space') {
        $amount = $currency_icon . ' ' . $amount;
    } elseif ($currency_position == 'after_price') {
        $amount = $amount . $currency_icon;
    } elseif ($currency_position == 'after_price_with_space') {
        $amount = $amount . ' ' . $currency_icon;
    } else {
        $amount = $currency_icon . $amount;
    }

    return $amount;
}

function currency_price($amount)
{
    // Session-dan istifadəçinin seçdiyi valyutanı yoxla
    $sessionCurrency = Session::get('currency');

    if ($sessionCurrency) {
        $currency_rate = $sessionCurrency['currency_rate'];
    } else {
        $defaultCurrency = Currency::where('is_default', 'yes')->first();
        $currency_rate = $defaultCurrency?->currency_rate ?? 1;
    }

    $amount = $amount * $currency_rate;
    return $amount;
}

function default_currency()
{
    $defaultCurrency = Currency::where('is_default', 'yes')->first();
    return [
        'currency_rate' => $defaultCurrency?->currency_rate ?? 1,
        'currency_icon' => $defaultCurrency?->currency_icon ?? '$',
        'currency_position' => $defaultCurrency?->currency_position ?? 'before_price',
        'currency_code' => $defaultCurrency?->currency_code ?? 'USD',
    ];
}

function revenue_calculate($total_income)
{
    $commission_type = GlobalSetting::where('key', 'commission_type')->value('value');
    $commission_per_sale = GlobalSetting::where('key', 'commission_per_sale')->value('value');


    $total_commission = 0.00;
    $net_income = $total_income;
    if ($commission_type == 'commission') {
        $total_commission = ($commission_per_sale / 100) * $total_income;
        $net_income = $total_income - $total_commission;
    }

    return $net_income;
}

function commission_calculate($total_income)
{
    $commission_type = GlobalSetting::where('key', 'commission_type')->value('value');
    $commission_per_sale = GlobalSetting::where('key', 'commission_per_sale')->value('value');


    $total_commission = 0.00;
    $net_income = $total_income;
    if ($commission_type == 'commission') {
        $total_commission = ($commission_per_sale / 100) * $total_income;
    }

    return $total_commission;
}


function getAllResourceFiles($dir, &$results = array())
{
    $files = scandir($dir);
    foreach ($files as $key => $value) {
        $path = $dir . "/" . $value;
        if (!is_dir($path)) {
            $results[] = $path;
        } else if ($value != "." && $value != "..") {
            getAllResourceFiles($path, $results);
        }
    }
    return $results;
}

function getRegexBetween($content)
{

    preg_match_all("%\{{ __\(['|\"](.*?)['\"]\) }}%i", $content, $matches1, PREG_PATTERN_ORDER);
    preg_match_all("%\@lang\(['|\"](.*?)['\"]\)%i", $content, $matches2, PREG_PATTERN_ORDER);
    preg_match_all("%trans\(['|\"](.*?)['\"]\)%i", $content, $matches3, PREG_PATTERN_ORDER);
    $Alldata = [$matches1[1], $matches2[1], $matches3[1]];
    $data = [];
    foreach ($Alldata as  $value) {
        if (!empty($value)) {
            foreach ($value as $val) {
                $data[$val] = $val;
            }
        }
    }
    return $data;
}

function generateLang($path = '')
{

    // user panel
    $paths = getAllResourceFiles(resource_path('views'));

    $paths = array_merge($paths, getAllResourceFiles(app_path()));

    $paths = array_merge($paths, getAllResourceFiles(base_path('Modules')));

    // end user panel

    $AllData = [];
    foreach ($paths as $key => $path) {
        $AllData[] = getRegexBetween(file_get_contents($path));
    }
    $modifiedData = [];
    foreach ($AllData as  $value) {
        if (!empty($value)) {
            foreach ($value as $val) {
                $modifiedData[$val] = $val;
            }
        }
    }

    $modifiedData = var_export($modifiedData, true);

    file_put_contents('lang/en/translate.php', "<?php\n return {$modifiedData};\n ?>");
}


function checkModule($module_name)
{
    $json_module_data = file_get_contents(base_path('modules_statuses.json'));
    $module_status = json_decode($json_module_data);

    if (isset($module_status->$module_name) && $module_status->$module_name && File::exists(base_path('Modules') . '/' . $module_name)) {
        return true;
    }

    return false;
}




function getPageSections($arr = false)
{
    $jsonUrl = resource_path('views\admin') . '\settings.json';
    $sections = json_decode(file_get_contents($jsonUrl));
    if ($arr) {
        $sections = json_decode(file_get_contents($jsonUrl), true);
        ksort($sections);
    }
    return $sections;
}



function getContent($dataKeys, $singleQuery = false, $limit = null, $orderById = false)
{
    $query = Frontend::query();

    if ($singleQuery) {
        $content = $query->where('data_keys', $dataKeys)
            ->orderBy('id', 'desc')
            ->first();
    } else {
        if ($limit != null) {
            $query->limit($limit);
        }

        if ($orderById) {
            $query->orderBy('id');
        } else {
            $query->orderBy('id', 'desc');
        }

        $content = $query->where('data_keys', $dataKeys)->get();
    }

    return $content;
}

function getTranslatedValue($content, $key)
{
    if (!$content) {
        return '';
    }

    $lang = 'en';

    $front_lang = Session::get('front_lang');

    if ($front_lang) {
        $lang = $front_lang;
    }

    // If translations exist and language is not English
    if ($lang !== 'en') {
        $translations = json_decode($content->data_translations, true);


        // Loop through the translations to find the matching language code
        foreach ($translations as $translation) {
            if (isset($translation['language_code']) && $translation['language_code'] === $lang) {
                // Return the translated value if it exists
                $decode_value = isset($translation['values'][$key]) ? $translation['values'][$key] : '';
                return html_decode($decode_value);
            }
        }


        // If no translation found for requested language, return default string

        $decode_value = isset($content->data_values[$key]) ? $content->data_values[$key] : '';

        return html_decode($decode_value);
    }

    // Fallback to English content
    $decode_value = isset($content->data_values[$key]) ? $content->data_values[$key] : '';

    return html_decode($decode_value);
}


function getImage($content, $key)
{

    return isset($content->data_values['images'][$key]) ? $content->data_values['images'][$key] : '';
}

function getSingleImage($content, $key)
{
    return isset($content->data_values[$key]) ? $content->data_values[$key] : '';
}
function getLink($link)
{
    $isValidUrl = filter_var($link, FILTER_VALIDATE_URL);
    $url = $isValidUrl ? $link : 'https://' . str_replace(' ', '', strtolower($link));
    return $url;
}

if (!function_exists('getImageOrPlaceholder')) {
    function getImageOrPlaceholder(?string $imagePath, string $size = '800x600'): string
    {
        if ($imagePath && file_exists(public_path($imagePath))) {
            return asset($imagePath);
        }

        return "https://placehold.co/{$size}?text={$size}";
    }
}

if (!function_exists('safe_image')) {
    /**
     * Şəkil üçün təhlükəsiz URL qaytarır.
     *
     * DB-də saxlanılan bəzi şəkil faylları silinib/itib (məs. köhnə bloq
     * şəkilləri) və hər səhifədə 404 verir. Bu helper faylın public/ altında
     * həqiqətən mövcud olub-olmadığını yoxlayır: varsa onu, yoxdursa fallback
     * (general_setting->not_found) və ya son olaraq mövcud lokal placeholder
     * qaytarır. Beləliklə broken şəkil 404 əvəzinə həmişə 200 (placeholder) verir.
     *
     * Yoxlama server tərəfindədir — fayl prod-da varsa real şəkil, yoxdursa
     * placeholder göstərilir (mühitə uyğun "self-heal").
     *
     * @param string|null $path     Əsas şəkil yolu (DB-dən)
     * @param string|null $fallback Placeholder (adətən $general_setting->not_found)
     */
    function safe_image($path, $fallback = null): string
    {
        $resolve = static function ($p) {
            $p = trim((string) ($p ?? ''));
            if ($p === '') {
                return null;
            }
            // Tam xarici URL → olduğu kimi (mövcudluğu yoxlaya bilmirik)
            if (preg_match('~^https?://~i', $p)) {
                return $p;
            }
            $relative = ltrim((string) parse_url($p, PHP_URL_PATH), '/');
            if ($relative !== '' && is_file(public_path($relative))) {
                return asset($p);
            }
            return null;
        };

        return $resolve($path)
            ?? $resolve($fallback)
            // Son zəmanətli fallback — repo-da mövcud olan lokal şəkil
            ?? asset('frontend/assets/img/shape/blog-shape-bg.jpg');
    }
}

function randomNumber($length = 10)
{
    $random = '';
    $possible = '0123456789';

    for ($i = 0; $i < $length; $i++) {
        $random .= $possible[rand(0, strlen($possible) - 1)];
    }

    return $random;
}


function getTranslatedSlides(?object $content, string $key): array
{
    if (!$content) {
        return [];
    }

    $lang = Session::get('front_lang', 'en');

    // Get default values (usually English)
    $defaultValues = $content->data_values[$key] ?? [];

    // Get translations array
    $translations = json_decode($content->data_translations, true);

    if (is_array($translations)) {
        foreach ($translations as $translation) {
            if (
                isset($translation['language_code'], $translation['values'][$key])
                && $translation['language_code'] === $lang
            ) {
                // Merge translated values with default to fill any missing keys
                if (is_array($translation['values'][$key]) && is_array($defaultValues)) {
                    return array_replace_recursive($defaultValues, $translation['values'][$key]);
                }
                return $translation['values'][$key];
            }
        }
    }

    // Fallback to English/default
    return $defaultValues;
}

function customPaginationCount($items)
{
    $from = ($items->currentPage() - 1) * $items->perPage() + 1;
    $to = min($from + $items->count() - 1, $items->total());
    $total = $items->total();

    return "Showing {$from} - {$to} of {$total} entries";
}

function serviceTypeTab()
{
    return ServiceType::select('id', 'name', 'image', 'icon')
        ->where('status', true)
        ->where('show_on_homepage', true)
        ->orderBy('id', 'desc')
        ->take(6)
        ->get();
}

function destinations()
{
    return Destination::select('id', 'name')
        ->where('status', true)
        ->get();
}

/**
 * Sanatoriums pinned to the top of the homepage list, in this order (site owner's request).
 * They are shown even if "popular / show on homepage" is off; only status = active is required.
 */
function homePinnedServiceSlugs(): array
{
    // Homepage «Санатории» block: fixed default list, shown in exactly this order (site owner, 25.12.2026).
    return [
        'ensana-sairme-north-5-sanatoriy-sairme-gruziya-2026', // Sairme North
        'sairme-hotels-and-resorts-2026',                      // Sairme South
        'borjomi-palace-sanatoriy-2026',
        'legends-tskaltubo-spa-resort',
        'prometheus-tskaltubo-sanatoriy-2026',
        'borjomi-likani-health-spa-centre',
        'gold-naftalan-hotel-spa-2026',
        'chinar-hotel-spa-naftalan-2026',
        'gashalti-health-hotel-naftalan-2026',
        'garabagh-resort-spa-naftalan-2026',
        'lankaran-springs-wellness-resort-2026',
        'naftalan-central-wellness-resort-2026',
        'shikhovo-sanatoriy-baku-lechenie-2026',
        'sanatoriy-bilgya-baku-lechenie-2026',
        'nafta-sanatoriy-naftalan-2026',
        'park-naftalan-sanatoriy-2026',
    ];
}

/**
 * Georgian sanatoriums the site owner promotes first (sales focus, Dec 2026), in this order.
 * Shown first on the homepage, in the catalog and resort lists (default sort) with a «Рекомендуем» badge.
 */
function prioritySanatoriumSlugs(): array
{
    return [
        'ensana-sairme-north-5-sanatoriy-sairme-gruziya-2026', // Sairme North
        'sairme-hotels-and-resorts-2026',                      // Sairme South
        'legends-tskaltubo-spa-resort',
        'prometheus-tskaltubo-sanatoriy-2026',
        'borjomi-palace-sanatoriy-2026',
        'borjomi-likani-health-spa-centre',
    ];
}

/** Position in prioritySanatoriumSlugs() (0..5) or PHP_INT_MAX for the rest; used as the first sort key. */
function sanatoriumPriorityRank($service): int
{
    $i = array_search((string) ($service?->slug ?? ''), prioritySanatoriumSlugs(), true);

    return $i === false ? PHP_INT_MAX : (int) $i;
}

/**
 * Country whose sanatoriums are shown first (homepage cards, resorts, menu, search filters, footer).
 * Admin → Website Setup → Company facts → «Приоритетная страна». '' = no priority.
 */
function priorityCountry(): string
{
    $value = company_fact('priority_country');

    return in_array($value, ['', 'none', '—'], true) ? '' : $value;
}

/** Is the text (a destination country / name, e.g. «Боржоми | Грузия») about the priority country? */
function isPriorityCountryText(?string $text): bool
{
    $country = priorityCountry();
    if ($country === '' || trim((string) $text) === '') {
        return false;
    }
    if ($country === 'Грузия') {
        return \App\Support\GeorgiaInfo::isGeorgianText($text);
    }

    return mb_stripos((string) $text, $country) !== false;
}

function isPriorityCountryDestination($destination): bool
{
    return $destination !== null && isPriorityCountryText(trim(($destination->country ?? '') . ' ' . ($destination->name ?? '')));
}

/**
 * «Все санатории Грузии →» target: the Georgia page once it exists (route front.tourbooking.hotels.georgia),
 * until then the catalog filtered by country.
 */
function georgiaHubUrl(): string
{
    if (\Illuminate\Support\Facades\Route::has('front.tourbooking.hotels.georgia')) {
        return route('front.tourbooking.hotels.georgia', [], false);
    }

    return '/sanatoriyi?country=' . rawurlencode('Грузия');
}

/**
 * Is the current page about Georgia? (Georgia page, Georgian resort pages, Georgian sanatorium pages.)
 * Used to put the Tbilisi phone first in the header.
 */
function isGeorgianPage(): bool
{
    $path = '/' . trim((string) request()->getPathInfo(), '/');
    if (preg_match('#(^|/|-)gruziya(/|$)#u', $path)) {
        return true;
    }
    $slug = (string) (request()->route('slug') ?? '');
    if ($slug === '' || request()->route()?->getName() !== 'front.tourbooking.services.show') {
        return false;
    }
    $georgian = \Illuminate\Support\Facades\Cache::remember('georgian_service_slugs', 600, function () {
        return Service::where('status', true)->with('destination:id,name,country')->get(['id', 'slug', 'destination_id'])
            ->filter(fn ($s) => \App\Support\GeorgiaInfo::isGeorgianService($s))
            ->pluck('slug')->all();
    });

    return in_array($slug, $georgian, true);
}

/**
 * Country of the current page for country-aware blocks (promo strip, «Акции»):
 * 'ge' — Georgian resort / sanatorium pages, 'az' — other resort and sanatorium pages,
 * null — everything else (home page, /akcii, blog …).
 */
function pageCountry(): ?string
{
    if (isGeorgianPage()) {
        return 'ge';
    }
    $name = (string) request()->route()?->getName();
    if (in_array($name, ['front.tourbooking.services.show', 'front.tourbooking.hotels.destination', 'front.tourbooking.hotels.destination.facet'], true)
        && (string) (request()->route('slug') ?? '') !== '') {
        return 'az';
    }

    return null;
}

/**
 * Header phones: Baku and Tbilisi (Company facts), Tbilisi first on Georgian pages.
 *
 * @return list<array{text: string, tel: string, city: string}>
 */
function headerPhones(): array
{
    $ru = app()->getLocale() !== 'en';
    $phones = [['text' => company_fact('phone_main'), 'tel' => company_fact('phone_main_tel'), 'city' => $ru ? 'Баку' : 'Baku']];
    if (company_fact('phone_second') !== '') {
        $tbilisi = ['text' => company_fact('phone_second'), 'tel' => company_fact('phone_second_tel'), 'city' => $ru ? 'Тбилиси' : 'Tbilisi'];
        if (isGeorgianPage()) {
            array_unshift($phones, $tbilisi);
        } else {
            $phones[] = $tbilisi;
        }
    }

    return $phones;
}

function popularServices($count = 16, $isPagination = false)
{
    $pinned = homePinnedServiceSlugs();

    $base = fn () => Service::select('id', 'price_per_person', 'slug', 'location', 'is_featured', 'badges', 'full_price', 'discount_price', 'is_new', 'duration', 'group_size', 'service_type_id', 'destination_id', 'is_per_person')
        ->where('status', true)
        ->withExists('myWishlist')
        ->with([
            'thumbnail:id,service_id,caption,file_path',
            'translation:id,service_id,locale,title,short_description',
            'destination:id,name,country',
        ])
        ->withCount('activeReviews')
        ->withAvg('activeReviews', 'rating');

    $query = $base()
        ->where('is_popular', true)
        ->where('show_on_homepage', true)
        ->latest();

    if ($isPagination) {
        return $query->paginate($count);
    }

    // Pinned sanatoriums first, in the order of homePinnedServiceSlugs().
    $pinnedServices = $base()
        ->whereIn('slug', $pinned)
        ->get()
        ->sortBy(fn ($s) => array_search($s->slug, $pinned, true))
        ->values()
        ->each(fn ($s) => $s->setAttribute('is_home_pinned', true));

    // Priority country (admin: Company facts → «Приоритетная страна»): its sanatoriums go first,
    // so new ones appear at the top automatically; the order inside each group is kept.
    $rest = $query->whereNotIn('slug', $pinned)->get()
        ->sortBy(fn ($s) => isPriorityCountryDestination($s->destination) ? 0 : 1)
        ->take(max(0, $count - $pinnedServices->count()));

    // Pinned keep their exact order; the priority-country sort applies only to the rest.
    return $pinnedServices->concat($rest->values())->values();
}

/**
 * Data source of the counts on the homepage destination cards («Лучшие курорты»):
 * a live DB query — `services_count` = number of published (status = true) services
 * (sanatorium pages) linked to each destination. Nothing is hardcoded.
 * Destinations without any published service are excluded, so empty cards never show.
 */
function popularDestinations($count = 4, $isPagination = false)
{
    $query = Destination::select('id', 'name', 'country', 'image', 'tags', 'slug')
        ->where('status', true)
        ->where('is_featured', true)
        ->whereHas('services', function ($query) {
            $query->where('status', true);
        })
        ->withCount(['services' => function ($query) {
            $query->where('status', true);
        }])
        ->latest();

    if ($isPagination) {
        return $query->paginate($count);
    }

    // Priority country first (e.g. Georgian resorts before Azerbaijani ones), then the usual order.
    return $query->get()
        ->sortBy(fn ($d) => isPriorityCountryDestination($d) ? 0 : 1)
        ->take($count)
        ->values();
}

/**
 * Ünvandan poçt indeksini (məs. AZ4600, AZ-1144, tək "4600") təmizləyir.
 * Sanatoriya kartlarında ünvan göstərilərkən istifadə olunur.
 */
if (!function_exists('cleanLocation')) {
    function cleanLocation($location)
    {
        if (empty($location)) {
            return $location;
        }
        $s = (string) $location;
        // AZ4600 / AZ 4600 / AZ-4600 / tək 4 rəqəmli poçt indeksi
        $s = preg_replace('/\b(?:AZ[\s\-]?)?\d{4}\b/i', '', $s);
        $s = preg_replace('/\s+,/', ',', $s);          // " ," → ","
        $s = preg_replace('/,\s*,/', ',', $s);         // ",," / ", ," → ","
        $s = preg_replace('/\s{2,}/', ' ', $s);        // çoxlu boşluq → tək
        $s = preg_replace('/^[\s,]+|[\s,]+$/', '', $s); // baş/son boşluq və vergül
        return trim($s);
    }
}
if (!function_exists('sanatoriumCountLabel')) {
    // "1 санаторий", "2 санатория", "5 санаториев" (EN: "1 sanatorium", "2 sanatoriums")
    function sanatoriumCountLabel($n)
    {
        $n = (int) $n;
        if (app()->getLocale() !== 'ru') {
            return $n . ' ' . ($n === 1 ? 'sanatorium' : 'sanatoriums');
        }
        $m10 = $n % 10;
        $m100 = $n % 100;
        if ($m10 === 1 && $m100 !== 11) {
            $w = 'санаторий';
        } elseif ($m10 >= 2 && $m10 <= 4 && ($m100 < 12 || $m100 > 14)) {
            $w = 'санатория';
        } else {
            $w = 'санаториев';
        }
        return $n . ' ' . $w;
    }
}

if (!function_exists('gscardReviewsLabel')) {
    function gscardReviewsLabel($n)
    {
        $n = (int) $n;
        if (app()->getLocale() !== 'ru') {
            return $n . ' ' . ($n === 1 ? 'review' : 'reviews');
        }
        $m10 = $n % 10;
        $m100 = $n % 100;
        if ($m10 === 1 && $m100 !== 11) {
            $w = 'отзыв';
        } elseif ($m10 >= 2 && $m10 <= 4 && ($m100 < 12 || $m100 > 14)) {
            $w = 'отзыва';
        } else {
            $w = 'отзывов';
        }
        return $n . ' ' . $w;
    }
}

if (!function_exists('gscardAddress')) {
    // "City, Country" without Google Plus Codes
    function gscardAddress($service)
    {
        $split = fn($v) => array_values(array_filter(array_map('trim', preg_split('/\s*,\s*|\s+[\x{2013}\x{2014}-]\s+/u', (string) $v))));
        $cityParts = $split($service?->destination?->name ?? '');
        $countryParts = $split($service?->destination?->country ?? '');
        if (!empty($cityParts)) {
            $city = $cityParts[0];
            $country = $countryParts[0] ?? ($cityParts[1] ?? '');
            return ($country !== '' && mb_strtolower($country) !== mb_strtolower($city)) ? $city . ', ' . $country : $city;
        }
        $s = preg_replace('/^\s*[A-Z0-9]{4,8}\+[A-Z0-9]{2,}\s*,?\s*/u', '', (string) $service?->location);
        $parts = array_values(array_unique(array_filter(array_map('trim', explode(',', $s)))));
        return implode(', ', array_slice($parts, -2));
    }
}

if (!function_exists('gscardBadges')) {
    // At most 2 badges: one primary + one feature
    function gscardBadges($service)
    {
        // Single source of truth for sanatorium badges: services.badges (edited in the admin panel).
        $list = [];
        foreach ((is_array($service?->badges) ? $service->badges : []) as $b) {
            $t = trim(is_array($b) ? ($b['text'] ?? '') : (string) $b);
            if ($t !== '' && !in_array($t, $list, true)) {
                $list[] = $t;
            }
        }
        if (empty($list) && $service?->is_featured == 1) {
            $list[] = 'Популярное';
        }
        if (sanatoriumPriorityRank($service) !== PHP_INT_MAX) {
            $list = array_values(array_unique(array_merge(['Рекомендуем'], $list)));
        }
        return $list;
    }
}

/**
 * Price markup for the front-end currency switcher: formatted text plus the base (USD) amount
 * in data-price-usd, so JavaScript can re-calculate it in the visitor's chosen currency.
 */
function currency_span($amount)
{
    $raw = number_format((float) $amount, 2, '.', '');
    return new \Illuminate\Support\HtmlString(
        '<span class="js-price" data-price-usd="' . $raw . '">' . e(currency($amount)) . '</span>'
    );
}

if (!function_exists('company_facts')) {
    /** Company facts and policies — one source of truth (Admin → Company facts). */
    function company_facts(): \App\Services\CompanyFacts
    {
        return \App\Services\CompanyFacts::instance();
    }
}

if (!function_exists('company_fact')) {
    function company_fact(string $key): string
    {
        return \App\Services\CompanyFacts::instance()->get($key);
    }
}

if (!function_exists('company_text')) {
    /** Text from the admin with company facts filled in ({working_hours}, {phone} …). */
    function company_text(?string $value): string
    {
        return \App\Services\CompanyFacts::instance()->text($value);
    }
}

if (!function_exists('img_attrs')) {
    /** Task 19: <img> attributes with WebP srcset, width/height, alt and lazy loading. */
    function img_attrs(?string $path, ?string $alt = '', array $options = []): string
    {
        return \App\Helpers\ResponsiveImage::attrs($path, $alt, $options);
    }
}

if (!function_exists('img_size_attrs')) {
    /** Task 19: width="…" height="…" of a local uploaded image ('' if unknown). */
    function img_size_attrs(?string $path): string
    {
        $s = \App\Helpers\ResponsiveImage::size($path);

        return $s ? 'width="' . $s[0] . '" height="' . $s[1] . '"' : '';
    }
}

if (!function_exists('gs_display_title')) {
    /** Task 28: displayed sanatorium name without the year («… 2026»); the slug and stored title are not changed. */
    function gs_display_title(?string $title): string
    {
        $t = preg_replace('/\s*[\(\[]?\b202\d\b[\)\]]?\s*/u', ' ', (string) $title);
        return (string) preg_replace('/^[\s\-–—|,]+|[\s\-–—|,]+$/u', '', (string) preg_replace('/\s{2,}/u', ' ', (string) $t));
    }
}

if (!function_exists('gs_page_url')) {
    /** Task 15: clean URL of a custom page (consultant → /ru/konsultaciya-vracha, transfer → /ru/transfer, video → /ru/video). */
    function gs_page_url(string $slug): string
    {
        $clean = \App\Http\Controllers\HomeController::CLEAN_PAGE_URLS[$slug] ?? null;

        return url('/' . ($clean ?? 'custom-page/' . $slug));
    }
}

if (!function_exists('gs_clean_link')) {
    /** Task 15: rewrites a stored link to an old /custom-page/{consultant|transfer|video} address to its clean URL. */
    function gs_clean_link(?string $url, string $fallbackSlug = ''): string
    {
        $url = trim((string) $url);
        if ($url === '') {
            return $fallbackSlug !== '' ? gs_page_url($fallbackSlug) : '';
        }
        if (preg_match('#^(?:https?://(?:www\.)?gosanatorium\.com)?/?(?:(?:ru|en|az)/)?custom-page/(consultant|transfer|video)/?(\?.*)?$#i', $url, $m)) {
            return gs_page_url(strtolower($m[1])) . ($m[2] ?? '');
        }

        return $url;
    }
}
