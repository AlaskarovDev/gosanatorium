<?php

declare(strict_types=1);

namespace Modules\TourBooking\App\Services;

use Illuminate\Support\Collection;
use Modules\TourBooking\App\Models\Destination;
use Modules\TourBooking\App\Models\Disease;
use Modules\TourBooking\App\Models\Service;

/**
 * SEO landing pages «resort × facet»: /hotels/{destination}/{facet}
 * (e.g. /ru/hotels/naftalan-azerbaydzhan/kozha, …/4-zvezdy, …/s-detmi).
 *
 * A facet is a treatment direction (disease slug), a star rating, «с детьми» or «с бассейном».
 * A page exists only when it lists at least MIN_ITEMS sanatoriums and the resort is big enough
 * (MIN_DESTINATION), so there are no thin copies of the resort page.
 * Titles/descriptions can be overridden in Admin → SEO (page key: landing.{destination}.{facet}).
 */
final class DestinationFacets
{
    public const MIN_ITEMS = 2;

    public const MIN_DESTINATION = 4;

    /** City in the prepositional case («в Нафталане»). */
    private const LOCATIVE = [
        'Нафталан' => 'Нафталане',
        'Ленкорань' => 'Ленкорани',
        'Лянкяран' => 'Лянкяране',
        'Баку' => 'Баку',
        'Боржоми' => 'Боржоми',
        'Цхалтубо' => 'Цхалтубо',
        'Саирме' => 'Саирме',
        'Сайрме' => 'Сайрме',
        'Габала' => 'Габале',
        'Шеки' => 'Шеки',
        'Губа' => 'Губе',
    ];

    private const STARS = [
        '5-zvezd' => 5,
        '4-zvezdy' => 4,
        '3-zvezdy' => 3,
    ];

    /**
     * Hand-written intros for the main Naftalan directions (Russian). Other pairs get a generic text
     * built from the real data (count, prices, sanatorium names).
     */
    private const INTROS = [
        'naftalan' => [
            'kozha' => 'Нафталан — один из немногих курортов, где кожные болезни лечат нафталановой нефтью. Курс обычно включает нафталановые ванны, аппликации и мази, а также физиотерапию. Чаще всего сюда едут с псориазом, экземой, нейродермитом и дерматитами. Длительность курса и число процедур назначает врач санатория после осмотра.',
            'sustavy' => 'Суставы и позвоночник — основной профиль санаториев Нафталана. Нафталановые ванны и аппликации назначают при артрите, артрозе, остеохондрозе, последствиях травм и грыжах позвоночника, вместе с массажем, ЛФК и физиотерапией. Курс обычно длится от 7 до 14 дней.',
            'nevrologiya' => 'В санаториях Нафталана лечат заболевания периферической нервной системы: невриты, радикулит, невралгии, последствия травм. Нафталановые процедуры совмещают с массажем, физиотерапией и лечебной физкультурой. Программу составляет невролог санатория.',
            'ginekologiya' => 'Гинекологические программы в Нафталане строятся на нафталановых ваннах, тампонах и аппликациях, их назначают при хронических воспалительных заболеваниях и некоторых формах бесплодия. Перед поездкой обязательно уточните противопоказания у своего врача.',
            'urologiya' => 'Урологические программы в санаториях Нафталана включают нафталановые процедуры, физиотерапию и консультацию уролога. Их назначают при хроническом простатите и других воспалительных заболеваниях. Объём лечения зависит от диагноза и пакета санатория.',
            'kardio' => 'При сердечно-сосудистых заболеваниях в Нафталане используют щадящие процедуры: нафталановые ванны в малой дозировке, физиотерапию, ЛФК. Решение о курсе принимает кардиолог санатория, поэтому возьмите с собой выписки и ЭКГ.',
            'diabet' => 'Для пациентов с диабетом и нарушениями обмена веществ санатории Нафталана предлагают программы с диетическим питанием, физиотерапией и наблюдением врача. Нафталан при этом используют как вспомогательное средство, например при диабетической нейропатии и ангиопатии.',
        ],
    ];

    public function __construct(private readonly DestinationListing $listing, private readonly Destination $destination)
    {
    }

    public function city(): string
    {
        return $this->listing->city();
    }

    public function cityLocative(): string
    {
        $city = $this->city();

        return self::LOCATIVE[$city] ?? $city;
    }

    /** Short resort key for hand-written texts: «naftalan-azerbaydzhan» → «naftalan». */
    private function resortKey(): string
    {
        return explode('-', (string) $this->destination->slug)[0];
    }

    /**
     * All facets of the resort that pass the thresholds.
     *
     * @return Collection<int, array{slug: string, type: string, label: string, count: int}>
     */
    public function available(?Collection $all = null): Collection
    {
        $all ??= $this->listing->all();
        if ($all->count() < self::MIN_DESTINATION) {
            return collect();
        }

        $facets = collect();

        $diseases = Disease::visible()->ordered()->get();
        foreach ($diseases as $disease) {
            $count = $all->filter(fn (Service $s) => $s->diseases->contains('id', $disease->id))->count();
            $facets->push(['slug' => (string) $disease->slug, 'type' => 'disease', 'label' => (string) $disease->name, 'count' => $count]);
        }
        foreach (self::STARS as $slug => $stars) {
            $count = $all->filter(fn (Service $s) => (int) $s->stars === $stars)->count();
            $facets->push(['slug' => $slug, 'type' => 'stars', 'label' => $stars . ' ' . DestinationListing::plural($stars, 'звезда', 'звезды', 'звёзд'), 'count' => $count]);
        }
        $facets->push(['slug' => 's-detmi', 'type' => 'kids', 'label' => 'С детьми', 'count' => $all->filter(fn (Service $s) => $s->child_min_age !== null)->count()]);
        $facets->push(['slug' => 's-basseynom', 'type' => 'pool', 'label' => 'С бассейном', 'count' => $all->filter(fn (Service $s) => $s->pool_indoor || $s->pool_outdoor)->count()]);

        return $facets->filter(fn ($f) => $f['count'] >= self::MIN_ITEMS)->values();
    }

    /** @return array{slug: string, type: string, label: string, count: int}|null */
    public function find(string $slug, ?Collection $all = null): ?array
    {
        return $this->available($all)->firstWhere('slug', $slug);
    }

    /** Filter for the facet. */
    public function matcher(array $facet): \Closure
    {
        return match ($facet['type']) {
            'disease' => fn (Service $s) => $s->diseases->contains('slug', $facet['slug']),
            'stars' => fn (Service $s) => (int) $s->stars === self::STARS[$facet['slug']],
            'kids' => fn (Service $s) => $s->child_min_age !== null,
            'pool' => fn (Service $s) => (bool) ($s->pool_indoor || $s->pool_outdoor),
        };
    }

    public function url(string $facet): string
    {
        return localize_front_url('/hotels/' . $this->destination->slug . '/' . $facet);
    }

    /**
     * Admin → SEO: add a row (page key only) for every landing page that has none yet. Empty title/description
     * mean «automatic text» (prices and counts stay current); filling them in the admin overrides the page.
     */
    public static function registerSeoKeys(): int
    {
        $added = 0;
        $existing = \App\Models\SeoMeta::pluck('page_key')->flip();
        foreach (array_merge(['guides'], array_map(fn ($g) => 'guide.' . $g, array_keys(\App\Support\Guides::all()))) as $key) {
            if (! $existing->has($key)) {
                \App\Models\SeoMeta::create(['page_key' => $key, 'robots' => 'index,follow']);
                $added++;
            }
        }
        Destination::where('status', true)->whereNotNull('slug')->where('slug', '!=', '')->get()
            ->each(function (Destination $d) use (&$added, $existing) {
                $facets = new self(new DestinationListing($d), $d);
                foreach ($facets->available() as $f) {
                    $key = self::pageKey($d, $f['slug']);
                    if (! $existing->has($key)) {
                        \App\Models\SeoMeta::create(['page_key' => $key, 'robots' => 'index,follow']);
                        $added++;
                    }
                }
            });

        return $added;
    }

    public static function pageKey(Destination $destination, string $facet): string
    {
        return 'landing.' . $destination->slug . '.' . $facet;
    }

    /**
     * H1, title, description, intro and FAQ for one facet, built from the real list.
     *
     * @return array{h1: string, title: string, description: string, intro: string, faq: array<int, array{q: string, a: string}>, crumb: string}
     */
    public function texts(array $facet, Collection $items): array
    {
        $in = $this->cityLocative();
        $gen = $this->listing->cityGenitive();
        $year = now('Asia/Baku')->year;
        $count = $items->count();
        $nSan = $count . ' ' . DestinationListing::plural($count, 'санаторий', 'санатория', 'санаториев');
        $min = $items->pluck('gs_from_price')->filter()->min();
        $from = $min ? '$' . number_format((float) $min, 0, '.', ' ') : null;
        $names = $items->map(fn (Service $s) => gs_display_title($s->translation?->title ?: $s->title))->filter()->take(5)->implode(', ');

        $disease = $facet['type'] === 'disease' ? Disease::active()->where('slug', $facet['slug'])->first() : null;

        switch ($facet['type']) {
            case 'disease':
                $h1base = $disease ? (string) $disease->h1 : 'Санатории: ' . $facet['label'];
                $h1 = $h1base . ' в ' . $in;
                $title = SeoText::fit(SeoText::withSuffix($h1 . ': цены ' . $year));
                $what = mb_strtolower($facet['label']);
                $description = "{$h1}: {$nSan}" . ($from ? ", цены от {$from} за ночь" : '') . '. Сравните программы лечения и забронируйте без предоплаты.';
                $intro = self::INTROS[$this->resortKey()][$facet['slug']]
                    ?? "В этой подборке — санатории {$gen}, в которых есть программы по направлению «{$facet['label']}». Состав процедур и длительность курса зависят от санатория и назначаются врачом после осмотра.";
                $crumb = trim(explode('/', $facet['label'])[0]);
                $faq = [
                    ['q' => "Сколько стоит лечение ({$what}) в {$in}?", 'a' => $from
                        ? "Цены в санаториях этой подборки начинаются от {$from} за ночь. Точная стоимость зависит от дат, номера и программы лечения, её видно в карточке санатория после выбора дат."
                        : 'Стоимость зависит от дат, номера и программы лечения. Выберите санаторий и даты, и мы рассчитаем цену.'],
                    ['q' => "Какие санатории {$gen} подходят ({$what})?", 'a' => "Сейчас в подборке {$nSan}: {$names}" . ($count > 5 ? ' и другие' : '') . '.'],
                    ['q' => 'На сколько дней ехать на лечение?', 'a' => 'Обычно курс лечения длится от 7 до 14 ночей. Минимальный срок и состав процедур указаны в карточке каждого санатория.'],
                    ['q' => 'Нужна ли предоплата?', 'a' => 'Нет, бронирование на GoSanatorium оформляется без предоплаты. Оплата производится в санатории.'],
                ];
                break;
            case 'stars':
                $stars = self::STARS[$facet['slug']];
                $h1 = "Санатории {$gen} {$stars} " . DestinationListing::plural($stars, 'звезда', 'звезды', 'звёзд');
                $title = SeoText::fit(SeoText::withSuffix($h1 . ': цены ' . $year . ' с лечением'));
                $description = "{$h1}: {$nSan}" . ($from ? ", цены от {$from} за ночь" : '') . '. Лечение, отзывы, бронирование без предоплаты.';
                $intro = "Подборка санаториев {$gen} категории {$stars}*. Во всех есть собственная лечебная база, питание и проживание в одном пакете. Сравните цены, программы и отзывы и выберите подходящий вариант.";
                $crumb = $facet['label'];
                $faq = [
                    ['q' => "Сколько стоит санаторий {$stars}* в {$in}?", 'a' => $from ? "Цены начинаются от {$from} за ночь, точная сумма зависит от дат и номера." : 'Цена зависит от дат и номера, выберите даты в карточке санатория.'],
                    ['q' => "Какие санатории {$stars}* есть в {$in}?", 'a' => "В подборке {$nSan}: {$names}" . ($count > 5 ? ' и другие' : '') . '.'],
                    ['q' => 'Нужна ли предоплата?', 'a' => 'Нет, бронирование на GoSanatorium оформляется без предоплаты. Оплата производится в санатории.'],
                ];
                break;
            case 'kids':
                $h1 = "Санатории {$gen} для отдыха с детьми";
                $title = SeoText::fit(SeoText::withSuffix($h1 . ' ' . $year . ': цены и условия'));
                $description = "{$h1}: {$nSan}, которые принимают детей" . ($from ? ", цены от {$from} за ночь" : '') . '. Возраст детей, лечение, бронирование без предоплаты.';
                $ages = $items->pluck('child_min_age')->filter(fn ($a) => $a !== null)->map(fn ($a) => (int) $a);
                $minAge = $ages->isNotEmpty() ? (int) $ages->min() : null;
                $ageShort = $minAge === null ? null : ($minAge === 0 ? 'с любого возраста' : 'с ' . $minAge . ' ' . DestinationListing::plural($minAge, 'года', 'лет', 'лет'));
                $ageText = $ageShort ? " Минимальный возраст ребёнка зависит от санатория, в этой подборке детей принимают {$ageShort}." : '';
                $intro = "Санатории {$gen}, которые принимают семьи с детьми.{$ageText} Стоимость места для ребёнка видна при бронировании номера. Нафталановые процедуры детям, как правило, не назначают, поэтому программу для ребёнка уточняйте заранее.";
                $crumb = 'С детьми';
                $faq = [
                    ['q' => "С какого возраста принимают детей в санатории {$gen}?", 'a' => $ageShort ? "В этой подборке детей принимают {$ageShort}. Условия каждого санатория указаны в его карточке." : 'Условия каждого санатория указаны в его карточке.'],
                    ['q' => 'Какие документы нужны на ребёнка?', 'a' => 'Свидетельство о рождении или паспорт ребёнка, а если ребёнок едет с одним из родителей или с родственником, может потребоваться нотариальное согласие. Медицинские справки уточняйте в санатории.'],
                    ['q' => 'Нужна ли предоплата?', 'a' => 'Нет, бронирование на GoSanatorium оформляется без предоплаты.'],
                ];
                break;
            default: // pool
                $h1 = "Санатории {$gen} с бассейном";
                $title = SeoText::fit(SeoText::withSuffix($h1 . ': цены ' . $year));
                $description = "{$h1}: {$nSan}" . ($from ? ", цены от {$from} за ночь" : '') . '. Лечение, бассейн, отзывы, бронирование без предоплаты.';
                $intro = "Санатории {$gen} с открытым или крытым бассейном. Бассейн входит в инфраструктуру санатория, а часы работы и сезон открытого бассейна уточняйте в карточке санатория.";
                $crumb = 'С бассейном';
                $faq = [
                    ['q' => "В каких санаториях {$gen} есть бассейн?", 'a' => "В подборке {$nSan}: {$names}" . ($count > 5 ? ' и другие' : '') . '.'],
                    ['q' => 'Нужна ли предоплата?', 'a' => 'Нет, бронирование на GoSanatorium оформляется без предоплаты.'],
                ];
        }

        return [
            'h1' => $h1,
            'title' => $title,
            'description' => DestinationListing::cleanMeta($description),
            'intro' => $intro,
            'about' => $disease?->public_description,
            'faq' => $faq,
            'crumb' => $crumb,
        ];
    }
}
