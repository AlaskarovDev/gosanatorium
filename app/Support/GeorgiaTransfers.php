<?php

namespace App\Support;

/**
 * Airport transfers to the Georgian resorts (homepage transfer block, «Как добраться» on Georgian
 * region and sanatorium pages) and GoTrip partner links.
 *
 * Fixed prices are the Legends Tskaltubo transfer prices; routes without a fixed price open the
 * GoTrip route page («Рассчитать трансфер»). Every GoTrip link keeps the partner ID p=gosanatorium
 * and never carries a fixed date (when=…), so GoTrip does not pre-fill a day in the past.
 */
class GeorgiaTransfers
{
    public const ANCHOR = 'gs-transfer';

    public const PARTNER = 'gosanatorium';

    /** GoTrip airport slugs → Russian airport names. */
    protected const AIRPORTS = [
        'kutaisi' => 'Аэропорт Кутаиси',
        'tbilisi' => 'Аэропорт Тбилиси',
        'batumi' => 'Аэропорт Батуми',
    ];

    /** GoTrip resort slugs → Russian names. */
    protected const RESORTS = [
        'tskaltubo' => 'Цхалтубо',
        'sairme' => 'Саирме',
        'borjomi' => 'Боржоми',
    ];

    /** Routes in display order: [airport, resort, label of the start, price (null = no fixed price), info]. */
    protected const ROUTES = [
        ['kutaisi', 'tskaltubo', 'Аэропорт Кутаиси', '$25 в одну сторону, $45 туда-обратно', '1–3 человека, ~20 км, около 25 минут'],
        ['tbilisi', 'tskaltubo', 'Тбилиси', '$150 в одну сторону', null],
        ['batumi', 'tskaltubo', 'Батуми', '$120 в одну сторону', null],
        ['kutaisi', 'sairme', 'Аэропорт Кутаиси', null, '~65 км, около 1 часа'],
        ['tbilisi', 'borjomi', 'Аэропорт Тбилиси', null, '~177 км, около 2,5 часа'],
        ['kutaisi', 'borjomi', 'Аэропорт Кутаиси', null, 'около 2,5–3 часов'],
    ];

    /**
     * Routes, optionally only for one resort ('tskaltubo' | 'sairme' | 'borjomi').
     *
     * @return list<array{from: string, to: string, resort: string, price: ?string, info: ?string, url: string, book: string}>
     */
    public static function routes(?string $resort = null): array
    {
        $out = [];
        foreach (self::ROUTES as [$airport, $to, $start, $price, $info]) {
            if ($resort !== null && $resort !== $to) {
                continue;
            }
            $from = self::AIRPORTS[$airport];
            $name = self::RESORTS[$to];
            $out[] = [
                'from' => $start,
                'to' => $name,
                'resort' => $to,
                'price' => $price,
                'info' => $info,
                'url' => self::gotripUrl($airport, $to),
                'book' => self::whatsappUrl($from . ' → ' . $name),
            ];
        }

        return $out;
    }

    /** Resort slug of a destination / sanatorium text («Боржоми | Грузия», «Tskaltubo»…), or null. */
    public static function resortOf(?string $text): ?string
    {
        $text = (string) $text;
        if (preg_match('/цхалтуб|tskaltub|tsqaltub|ckaltub/iu', $text)) {
            return 'tskaltubo';
        }
        if (preg_match('/саирм|sairme/iu', $text)) {
            return 'sairme';
        }
        if (preg_match('/боржом|borjom|borzhom/iu', $text)) {
            return 'borjomi';
        }

        return null;
    }

    /** Resort of a sanatorium (by its destination, then by its slug). */
    public static function resortOfService($service): ?string
    {
        $d = $service?->destination;

        return self::resortOf(trim(($d->name ?? '') . ' ' . ($d->slug ?? '')))
            ?? self::resortOf((string) ($service->slug ?? ''));
    }

    /** GoTrip route page in the same format as the sanatorium pages, without a pre-filled date. */
    public static function gotripUrl(string $airport, string $resort): string
    {
        return 'https://gotrip.ge/en/transfer/from-' . $airport . '_airport-to-' . $resort . '?' . http_build_query([
            'p' => self::PARTNER,
            'load' => 1,
            'sort_price_asc' => 1,
            'landing' => 'true',
            'hottransfer' => 0,
            'page' => 1,
        ]);
    }

    /**
     * A GoTrip link written in a text (admin HTML): drop the fixed date (when=…) and make sure the
     * partner ID p=gosanatorium is there. Other parameters (pick-up place etc.) stay as they are.
     */
    public static function fixGotripUrl(string $url): string
    {
        if (!preg_match('#^https?://(?:www\.)?gotrip\.ge(?:/|$)#i', $url)) {
            return $url;
        }
        $hash = '';
        if (($h = strpos($url, '#')) !== false) {
            $hash = substr($url, $h);
            $url = substr($url, 0, $h);
        }
        [$base, $query] = array_pad(explode('?', $url, 2), 2, '');
        // keep the raw (already encoded) parameters, only remove / replace whole pairs
        $pairs = array_values(array_filter(explode('&', $query), function ($pair) {
            $key = strtolower(rawurldecode(explode('=', $pair, 2)[0]));

            return $pair !== '' && $key !== 'when' && $key !== 'p';
        }));
        array_unshift($pairs, 'p=' . self::PARTNER);

        return $base . '?' . implode('&', $pairs) . $hash;
    }

    /** Fix every GoTrip link inside a piece of HTML. */
    public static function fixHtml(?string $html): string
    {
        $html = (string) $html;
        if ($html === '' || stripos($html, 'gotrip') === false) {
            return $html;
        }

        return preg_replace_callback('/(\bhref\s*=\s*)(["\'])(https?:\/\/(?:www\.)?gotrip\.ge[^"\']*)\2/i', function ($m) {
            $url = html_entity_decode($m[3], ENT_QUOTES | ENT_HTML5, 'UTF-8');

            return $m[1] . $m[2] . e(self::fixGotripUrl($url)) . $m[2];
        }, $html) ?? $html;
    }

    /** WhatsApp request for a route with a fixed price. */
    protected static function whatsappUrl(string $route): string
    {
        $base = function_exists('company_fact') ? (string) company_fact('whatsapp_url') : '';
        if ($base === '') {
            $base = 'https://wa.me/994519158894';
        }

        return $base . '?text=' . rawurlencode('Здравствуйте! Хочу заказать трансфер: ' . $route . '.');
    }
}
