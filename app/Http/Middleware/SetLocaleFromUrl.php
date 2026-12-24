<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

class SetLocaleFromUrl
{
    public function handle(Request $request, Closure $next): Response
    {
        $langs = config('site_languages', []);
        $codes = array_keys($langs);
        if (empty($codes)) {
            $codes = ['ru', 'az'];
            $langs = ['ru' => ['native' => true], 'az' => ['native' => true]];
        }
        $pattern = implode('|', array_map('preg_quote', $codes));

        $path = $request->getPathInfo();

        // Task 15: one URL format — non-www host and no trailing slash, each with a single 301.
        if (in_array($request->getMethod(), ['GET', 'HEAD'], true)) {
            $host = $request->getHost();
            $isWww = stripos($host, 'www.') === 0;
            // «Приведи друга»: /ru/?ref=CODE → no slash hop here; CaptureReferral answers with one 302 to the clean URL
            $hasSlash = $path !== '/' && substr($path, -1) === '/' && ! $request->query->has('ref');
            if ($isWww || $hasSlash) {
                $cleanHost = $isWww ? substr($host, 4) : $host;
                $cleanPath = $hasSlash ? (rtrim($path, '/') ?: '/') : $path;
                if ($cleanPath === '/') {
                    $cleanPath = '/ru'; // home is /ru — avoid a second hop
                }
                $qs = $request->server->get('QUERY_STRING', '');

                return redirect()->away('https://' . $cleanHost . $cleanPath . ($qs !== '' ? '?' . $qs : ''), 301);
            }
        }

        // Admin/agency dil prefiksiz qalır: /az/admin → /admin
        if (preg_match('#^/(' . $pattern . ')/(admin|agency)(/|$)#', $path)) {
            $stripped = preg_replace('#^/(' . $pattern . ')#', '', $path);
            return redirect($stripped . ($request->getQueryString() ? '?' . $request->getQueryString() : ''));
        }

        if (preg_match('#^/(' . $pattern . ')(/.*)?$#', $path, $matches)) {
            $code = $matches[1];
            $newPath = ($matches[2] ?? '') ?: '/';

            // Disabled prefixes (not in the picker) → one 301 to the same page on the default language.
            if (! \App\Support\SiteLanguages::isActive($code)) {
                $default = \App\Support\SiteLanguages::default();
                if (in_array($request->getMethod(), ['GET', 'HEAD'], true)) {
                    $qs = $request->server->get('QUERY_STRING', '');
                    $target = '/' . $default . ($newPath === '/' ? '' : $newPath);

                    return redirect()->away($request->getSchemeAndHttpHost() . $target . ($qs !== '' ? '?' . $qs : ''), 301);
                }
                $code = $default;
            }

            // Seçilmiş dil yadda qalsın: müştəri /az-da gəzərkən köhnə /ru linkinə (DB məzmunu, JS)
            // düşsə və ya saytı birbaşa açsa (referer yoxdur, məs. keşlənmiş / → /ru 301),
            // eyni səhifənin seçdiyi dildəki versiyasına qaytarılır. Kənar saytdan gələn /ru linki ru qalır.
            if ($code === \App\Support\SiteLanguages::default() && in_array($request->getMethod(), ['GET', 'HEAD'], true)) {
                $pref = self::preferredLang($request);
                $hasReferer = (string) $request->headers->get('referer', '') !== '';
                if ($pref && $pref !== $code && (! $hasReferer || self::refererLang($request, $pattern) === $pref)) {
                    $qs = $request->server->get('QUERY_STRING', '');

                    return self::noStore(redirect()->away($request->getSchemeAndHttpHost() . '/' . $pref . ($newPath === '/' ? '' : $newPath) . ($qs !== '' ? '?' . $qs : ''), 302));
                }
            }

            $qs = $request->server->get('QUERY_STRING', '');
            $newRequestUri = $newPath . ($qs ? '?' . $qs : '');

            $server = $request->server->all();
            $server['REQUEST_URI'] = $newRequestUri;
            unset($server['PATH_INFO']);

            $request->initialize(
                $request->query->all(),
                $request->request->all(),
                $request->attributes->all(),
                $request->cookies->all(),
                $request->files->all(),
                $server,
                $request->getContent()
            );

            $cfg = $langs[$code] ?? [];
            $isNative = $cfg['native'] ?? false;

            // Yalnız "native" dil (ru) öz real məzmununu göstərir.
            // Qalan dillər ru məzmununu göstərir, Google client-side çevirir.
            $contentLocale = $isNative ? $code : 'ru';
            app()->setLocale($contentLocale);

            // detected_lang → SyncLocaleToSession/CurrencyLangauge məzmun locale-ni
            // bundan götürür (tərcümə dilləri üçün ru olmalıdır).
            $request->attributes->set('detected_lang', $contentLocale);
            // display_lang → bayraq düyməsi hansı dilin seçildiyini bundan bilir (URL prefiksi).
            $request->attributes->set('display_lang', $code);
            // gt_lang → Google tərcümə hədəfi (native = null = tərcümə yoxdur).
            $request->attributes->set('gt_lang', $isNative ? null : ($cfg['gt'] ?? $code));

            $root = $request->getSchemeAndHttpHost();
            $urlGen = app('url');
            (function () use ($root) {
                $this->assetRoot = $root;
            })->call($urlGen);
            URL::forceRootUrl($root . '/' . $code);
        } else {
            // Prefiksiz URL gəldi.
            // SEO üçün bütün front səhifələri əsas dilə (/ru) 301 yönləndirilir.
            // Admin/agency/api/payment, fayllar (.xml, .txt, ...) və qeyri-GET
            // sorğular istisnadır — onlar prefiksiz qalır.
            $defaultCode = 'ru';
            foreach ($langs as $c => $cfg) {
                if (!empty($cfg['native'])) {
                    $defaultCode = $c;
                    break;
                }
            }
            if (!in_array($defaultCode, $codes, true)) {
                $defaultCode = $codes[0] ?? 'ru';
            }

            $isSafeMethod = in_array($request->getMethod(), ['GET', 'HEAD'], true);
            $isExcluded = preg_match(
                '#^/(admin|agency|api|payment|clear|migrate|storage|build|livewire|broadcasting|sitemap\.xml|robots\.txt|download-file|language-switcher|currency-switcher|theme)(/|$)#i',
                $path
            );
            // Fayl uzantısı olan yollar (məs. /sitemap.xml, /favicon.ico, /file.html)
            $isFile = preg_match('#\.[a-zA-Z0-9]{2,5}$#', $path);

            if ($isSafeMethod && !$isExcluded && !$isFile) {
                $qs = $request->getQueryString();

                // Müştəri dili əvvəl dəyişibsə (gs_lang cookie), ana səhifə həmin dildə açılır.
                $pref = self::preferredLang($request);
                if ($pref && $pref !== $defaultCode) {
                    return self::noStore(redirect('/' . $pref . ($path === '/' ? '' : $path) . ($qs ? '?' . $qs : ''), 302));
                }

                $target = '/' . $defaultCode . ($path === '/' ? '' : $path);

                return redirect($target . ($qs ? '?' . $qs : ''), 301);
            }

            // Prefiksiz qalan yollar (admin və s.) — köhnə davranış saxlanılır
            app()->setLocale('en');
            $request->attributes->set('detected_lang', 'ru');
            $request->attributes->set('display_lang', 'ru');
        }

        return $next($request);
    }

    /** Müştərinin seçdiyi dil (gs_lang cookie, JS yazır), aktiv deyilsə null. */
    private static function preferredLang(Request $request): ?string
    {
        $pref = (string) $request->cookies->get('gs_lang', '');

        return $pref !== '' && \App\Support\SiteLanguages::isActive($pref) ? $pref : null;
    }

    /** Referer bizim saytdırsa, onun dil prefiksi. */
    private static function refererLang(Request $request, string $pattern): ?string
    {
        $ref = (string) $request->headers->get('referer', '');
        if ($ref === '') {
            return null;
        }
        $host = parse_url($ref, PHP_URL_HOST);
        if (! $host || preg_replace('/^www\./i', '', $host) !== preg_replace('/^www\./i', '', $request->getHost())) {
            return null;
        }
        $path = parse_url($ref, PHP_URL_PATH) ?: '/';

        return preg_match('#^/(' . $pattern . ')(?=/|$)#', $path, $m) ? $m[1] : null;
    }

    private static function noStore(Response $response): Response
    {
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('Vary', 'Cookie');

        return $response;
    }
}
