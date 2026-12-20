<?php

namespace App\Support;

/**
 * Rewrites old internal links inside admin-written HTML (blog posts, sanatorium descriptions)
 * to their final canonical URL, so visitors and crawlers do not go through a 301 hop:
 * missing /ru prefix, trailing slash and a few renamed pages.
 * Only the rendered HTML changes; the texts in the database are not touched.
 */
class InternalLinks
{
    /** Old path → current path (both without the /ru prefix unless shown). */
    protected const RENAMED = [
        '/custom-page/transfer' => '/ru/transfer',
        '/ru/custom-page/transfer' => '/ru/transfer',
        '/ru/blog/-strahovka-gruziya-2026-' => '/ru/blog/obiazatelnaia-straxovka-dlia-vieezda-v-gruziiu-v-2026-godu-vse-cto-nuzno-znat-turistam-iz-rossii-i-sng',
        '/ru/blog/borjomi-ili-tskaltubo-2026' => '/ru/blog/borzomi-ili-cxaltubo-cto-vybrat-dlia-leceniia-v-2026-godu',
        '/ru/diseases/bolezni-nervnoj-sistemy' => '/ru/bolezni/nevrologiya',
        '/ru/diseases/bolezni-sustavov' => '/ru/bolezni/sustavy',
        '/ru/diseases/psoriaz' => '/ru/bolezni/kozha',
    ];

    /** Paths that are files or non-localized sections. */
    protected const SKIP = '#^/(uploads|frontend|storage|images|img|assets|css|js|build|vendor|admin|user|api|livewire|sitemap)(/|$)|\.[a-z0-9]{2,5}$#i';

    public static function normalize(?string $html): string
    {
        // GoTrip partner links: no fixed past date, always p=gosanatorium
        $html = GeorgiaTransfers::fixHtml((string) $html);
        if ($html === '' || stripos($html, 'href') === false) {
            return $html;
        }

        return preg_replace_callback('/(\bhref\s*=\s*)(["\'])(.*?)\2/i', function ($m) {
            $url = self::url(html_entity_decode($m[3], ENT_QUOTES | ENT_HTML5, 'UTF-8'));

            return $url === null ? $m[0] : $m[1] . $m[2] . e($url) . $m[2];
        }, $html) ?? $html;
    }

    /** Canonical form of one internal URL, or null when it is not ours / already fine. */
    public static function url(string $href): ?string
    {
        if (!preg_match('#^(?:https?://(?:www\.)?gosanatorium\.com)?(/[^?\#]*)?(\?[^\#]*)?(\#.*)?$#i', trim($href), $m)) {
            return null; // external, mailto:, tel:, javascript:, relative without slash
        }
        $absolute = stripos($href, 'http') === 0;
        $path = $m[1] ?? '';
        $rest = ($m[2] ?? '') . ($m[3] ?? '');
        if ($path === '' && !$absolute) {
            return null; // "#anchor" or "?query"
        }
        if ($path === '' || $path === '/') {
            $new = '/ru';
        } elseif (preg_match(self::SKIP, $path)) {
            return null;
        } else {
            $new = $path === '/' ? $path : rtrim($path, '/');
            if (!preg_match('#^/(ru|az|en)(/|$)#', $new)) {
                $new = '/ru' . $new;
            }
            $new = self::RENAMED[$new] ?? self::RENAMED[substr($new, 3)] ?? $new;
        }

        $result = ($absolute ? 'https://gosanatorium.com' : '') . $new . $rest;

        return $result === $href ? null : $result;
    }
}
