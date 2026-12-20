<?php

declare(strict_types=1);

namespace App\Support;

/**
 * «Поездка в Грузию: важно знать» — one block (insurance, visa, payment, airports, no prepayment) shown on every
 * Georgian page: resort lists (/hotels/*-gruziya), sanatorium pages and /faq. Plus «Способы оплаты при заселении»
 * per Georgian sanatorium.
 *
 * Edited in the admin panel («🇬🇪 Поездка в Грузию») and saved to storage/app/georgia-info.json
 * (storage/ is never touched by the FTP deploy). Until the first save the texts below are used.
 */
final class GeorgiaInfo
{
    /** Shown next to the price when a sanatorium has no payment methods filled in. */
    public const PAYMENT_FALLBACK = 'Способ оплаты уточнит менеджер';

    /** Anchor of the block on the page (the line next to the price links here). */
    public const ANCHOR = 'georgia-info';

    /** @return array<string, mixed> */
    public static function defaults(): array
    {
        return [
            'title' => 'Поездка в Грузию: важно знать',
            'items' => [
                ['icon' => '🩺', 'lead' => 'Страховка обязательна.', 'text' => 'С 1 января 2026 года иностранные туристы должны иметь медицинскую страховку на весь срок поездки с покрытием не менее 30 000 лари (рекомендуем полис от $30 000). Полис — на английском или грузинском языке. Без страховки могут не впустить в страну, штраф — 300 лари.'],
                ['icon' => '🛂', 'lead' => 'Виза не нужна.', 'text' => 'Гражданам России и Казахстана можно находиться в Грузии без визы до 365 дней. Нужен заграничный паспорт — внутренний паспорт не подходит.'],
                ['icon' => '💳', 'lead' => 'Оплата.', 'text' => 'Российские карты Visa, Mastercard и «Мир» в Грузии не работают. Возьмите наличные: доллары, евро или рубли можно обменять на лари в банках и обменных пунктах. Способы оплаты в санатории указаны на его странице.'],
                ['icon' => '✈️', 'lead' => 'Как добраться.', 'text' => 'Для Цхалтубо и Саирме ближайший аэропорт — Кутаиси (KUT). До Боржоми удобнее из Тбилиси (TBS): около 2–2,5 часа.'],
                ['icon' => '✅', 'lead' => 'Без предоплаты.', 'text' => 'Вы платите прямо в санатории при заселении.'],
            ],
            'price_note' => 'Для въезда в Грузию нужна страховка',
            'price_note_link' => 'подробнее',
            'faq_title' => 'Грузия',
            // Questions on /faq, built from the items above (item index → answer).
            'faq' => [
                ['q' => 'Нужна ли страховка для поездки в Грузию?', 'items' => [0]],
                ['q' => 'Нужна ли виза в Грузию?', 'items' => [1]],
                ['q' => 'Как оплатить проживание в Грузии гостям из России?', 'items' => [2, 4]],
            ],
            // «Способы оплаты при заселении», taken from each sanatorium's own page. Empty → PAYMENT_FALLBACK.
            'payment' => [
                'legends-tskaltubo-spa-resort' => 'наличные (лари) или карта Visa / Mastercard / American Express',
                'borjomi-palace-sanatoriy-2026' => 'наличные (лари) или карта Visa / Mastercard / American Express',
                'borjomi-likani-health-spa-centre' => 'только карта Visa / Mastercard / Maestro или банковский перевод, наличные не принимаются',
                'sairme-hotels-and-resorts-2026' => 'наличные (лари) или карта Visa / Mastercard / Maestro / JCB / American Express',
                'prometheus-tskaltubo-sanatoriy-2026' => 'наличные (лари) или карта Visa / American Express',
                'ensana-sairme-north-5-sanatoriy-sairme-gruziya-2026' => '',
            ],
        ];
    }

    public static function storePath(): string
    {
        return storage_path('app/georgia-info.json');
    }

    /** @var array<string, mixed>|null */
    private static ?array $cache = null;

    /** @return array<string, mixed> */
    public static function get(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }
        $data = null;
        $path = self::storePath();
        if (is_file($path)) {
            $json = json_decode((string) file_get_contents($path), true);
            if (is_array($json)) {
                $data = $json;
            }
        }

        return self::$cache = self::normalize($data ?? self::defaults());
    }

    /** @param array<string, mixed> $data */
    public static function save(array $data): void
    {
        $path = self::storePath();
        if (is_file($path)) {
            @copy($path, $path . '.bak');
        }
        $tmp = $path . '.tmp';
        file_put_contents($tmp, json_encode(self::normalize($data), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT), LOCK_EX);
        rename($tmp, $path);
        self::$cache = null;
    }

    /**
     * @param array<string, mixed> $d
     * @return array<string, mixed>
     */
    public static function normalize(array $d): array
    {
        $def = self::defaults();
        $str = fn ($v) => trim((string) (is_scalar($v) ? $v : ''));

        $items = [];
        foreach ((array) ($d['items'] ?? []) as $it) {
            if (! is_array($it)) {
                continue;
            }
            $row = ['icon' => $str($it['icon'] ?? ''), 'lead' => $str($it['lead'] ?? ''), 'text' => $str($it['text'] ?? '')];
            if ($row['lead'] !== '' || $row['text'] !== '') {
                $items[] = $row;
            }
        }

        $faq = [];
        foreach ((array) ($d['faq'] ?? $def['faq']) as $f) {
            if (! is_array($f) || $str($f['q'] ?? '') === '') {
                continue;
            }
            $faq[] = ['q' => $str($f['q']), 'items' => array_values(array_map('intval', (array) ($f['items'] ?? [])))];
        }

        $payment = [];
        foreach ((array) ($d['payment'] ?? []) as $slug => $text) {
            $payment[(string) $slug] = $str($text);
        }

        return [
            'title' => $str($d['title'] ?? '') ?: $def['title'],
            'items' => $items,
            'price_note' => $str($d['price_note'] ?? '') ?: $def['price_note'],
            'price_note_link' => $str($d['price_note_link'] ?? '') ?: $def['price_note_link'],
            'faq_title' => $str($d['faq_title'] ?? '') ?: $def['faq_title'],
            'faq' => $faq,
            'payment' => $payment,
        ];
    }

    /** Is the text (destination country / name) about Georgia? */
    public static function isGeorgianText(?string $text): bool
    {
        return (bool) preg_match('/груз|georgia|gürcüstan|gurcustan|sakartvelo/iu', (string) $text);
    }

    /** Is the sanatorium in Georgia (by its resort's country / name)? */
    public static function isGeorgianService($service): bool
    {
        $d = $service?->destination;

        return $d !== null && self::isGeorgianText(trim(($d->country ?? '') . ' ' . ($d->name ?? '')));
    }

    /** «Способы оплаты при заселении» of a sanatorium (fallback text when empty). */
    public static function payment(?string $slug): string
    {
        $text = self::get()['payment'][(string) $slug] ?? '';

        return $text !== '' ? $text : self::PAYMENT_FALLBACK;
    }

    /**
     * /faq questions with answers (plain text) built from the block items.
     *
     * @return list<array{q: string, a: string}>
     */
    public static function faqItems(): array
    {
        $data = self::get();
        $out = [];
        foreach ($data['faq'] as $f) {
            $parts = [];
            foreach ($f['items'] as $i) {
                if (isset($data['items'][$i])) {
                    // first point: its text only (the question already says what it is about); next ones with their bold start
                    $it = $data['items'][$i];
                    $parts[] = $parts === [] && $it['text'] !== '' ? $it['text'] : trim($it['lead'] . ' ' . $it['text']);
                }
            }
            if ($parts) {
                $out[] = ['q' => $f['q'], 'a' => implode(' ', $parts)];
            }
        }

        return $out;
    }
}
