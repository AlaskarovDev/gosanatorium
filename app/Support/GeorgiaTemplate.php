<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\TourBooking\App\Models\Destination;
use Modules\TourBooking\App\Models\Service;
use Modules\TourBooking\App\Models\ServiceType;
use Modules\TourBooking\App\Services\FromPrice;

/**
 * Template «Санаторий в Грузии» (Admin → «🇬🇪 Каталог Грузии» → «Создать по шаблону»).
 *
 * create(): a new, unpublished Georgian sanatorium with every block of the page prepared
 * (description with sections, «Что включено», check-in/out, price basis). Blocks that come from
 * the catalog automatically («Как добраться» + GoTrip, «Способы оплаты при заселении», «Поездка в Грузию»,
 * reviews, FAQ) appear by themselves once the sanatorium belongs to a Georgian resort.
 *
 * checklist(): the blocks of the page with their state. A Georgian sanatorium cannot be published
 * (status on) while a required block is empty — ServiceController::store()/update() keep it as a draft.
 */
final class GeorgiaTemplate
{
    /** Marker left in the template texts; a text that still has it counts as empty. */
    public const TODO = '[Заполните';

    public static function descriptionTemplate(string $title, string $resort): string
    {
        $t = e($title);
        $r = e($resort);

        return <<<HTML
<p>{$t} — санаторий в {$r} (Грузия). [Заполните: 2–3 предложения о санатории — расположение, природа, источники, для кого подходит.]</p>
<h3>Лечение</h3>
<p>[Заполните: основные направления лечения и лечебные факторы (минеральная вода, грязи, климат).]</p>
<h3>Питание</h3>
<p>[Заполните: тип питания (шведский стол / меню), диетическое питание.]</p>
<h3>Инфраструктура</h3>
<p>[Заполните: бассейн, SPA, территория, Wi-Fi, парковка.]</p>
HTML;
    }

    /** @return list<string> «Что включено» by default */
    public static function includedDefaults(): array
    {
        return [
            'Проживание в выбранном номере',
            'Питание по программе',
            'Консультация врача',
            'Лечебные процедуры по программе',
            'Бассейн и зона отдыха',
            'Wi-Fi',
        ];
    }

    /** Sanatorium type used by the existing Georgian sanatoriums (fallback: «sanatoriums»/«hotels», then the first active type). */
    public static function serviceTypeId(): ?int
    {
        $georgianType = Service::query()
            ->whereIn('destination_id', GeorgiaHub::destinations()->pluck('id'))
            ->whereNotNull('service_type_id')
            ->groupBy('service_type_id')
            ->selectRaw('service_type_id, count(*) as c')
            ->orderByDesc('c')
            ->value('service_type_id');
        if ($georgianType) {
            return (int) $georgianType;
        }

        return (int) (ServiceType::whereIn('slug', ['sanatoriums', 'hotels'])->value('id') ?: ServiceType::where('status', true)->value('id')) ?: null;
    }

    public static function uniqueSlug(string $base): string
    {
        $base = trim(Str::slug($base, '-', 'en'), '-') ?: 'sanatoriy-gruziya';
        $slug = $base;
        for ($i = 2; Service::where('slug', $slug)->exists(); $i++) {
            $slug = $base . '-' . $i;
        }

        return $slug;
    }

    /** New unpublished Georgian sanatorium with the template blocks. */
    public static function create(string $title, Destination $destination, ?int $userId): Service
    {
        $resort = (new \Modules\TourBooking\App\Services\DestinationListing($destination))->city();
        $description = self::descriptionTemplate($title, $resort);
        $included = '<ul>' . implode('', array_map(fn ($i) => '<li>' . e($i) . '</li>', self::includedDefaults())) . '</ul>';

        $data = [
            'title' => $title,
            'slug' => self::uniqueSlug($title . ' ' . Str::slug($resort, '-', 'ru') . ' gruziya'),
            'description' => $description,
            'short_description' => 'Санаторий в ' . $resort . ', Грузия. Бронирование без предоплаты — оплата при заселении.',
            'service_type_id' => self::serviceTypeId(),
            'destination_id' => $destination->id,
            'location' => $resort . ', Грузия',
            'is_per_person' => true,
            'price_per_person' => 0,
            'check_in_time' => '14:00',
            'check_out_time' => '12:00',
            'status' => false,
            'is_new' => true,
        ];
        foreach (['price_basis' => FromPrice::BASIS_PERSON, 'min_stay_nights' => 7] as $col => $val) {
            if (Schema::hasColumn('services', $col)) {
                $data[$col] = $val;
            }
        }

        $service = Service::create($data);
        \Modules\TourBooking\App\Models\ServiceTranslation::updateOrCreate(
            ['service_id' => $service->id, 'locale' => 'ru'],
            [
                'title' => $title,
                'description' => $description,
                'short_description' => $data['short_description'],
                'included' => $included,
                'amenities' => [],
            ]
        );
        FromPrice::flush();

        return $service;
    }

    private static function filled(?string $html): bool
    {
        $html = (string) $html;

        return trim(strip_tags($html)) !== '' && ! str_contains($html, self::TODO);
    }

    /**
     * Blocks of the template page with their state.
     *
     * @param array<string, mixed> $override values just submitted in the edit form (not saved yet)
     * @return list<array{key: string, label: string, ok: bool, required: bool, hint: string}>
     */
    public static function checklist(Service $service, array $override = []): array
    {
        $service->loadMissing(['media', 'rooms', 'diseases', 'treatmentItems', 'priceLists', 'destination']);
        $ru = \Modules\TourBooking\App\Models\ServiceTranslation::where('service_id', $service->id)->where('locale', 'ru')->first();
        $val = fn (string $k) => array_key_exists($k, $override) ? $override[$k] : $service->getAttribute($k);

        $title = trim((string) ($override['title'] ?? ($ru->title ?? $service->title)));
        $description = (string) ($override['description'] ?? ($ru->description ?? $service->description));
        $photos = $service->media->filter(fn ($m) => preg_match('/\.(jpe?g|png|webp|gif|avif)$/i', (string) $m->file_path))->count();
        $rooms = $service->rooms->filter(fn ($r) => (bool) $r->status);
        $pricedRooms = $rooms->filter(fn ($r) => (float) $r->price_per_night > 0);
        $roomsDetailed = $pricedRooms->filter(fn ($r) => (int) $r->room_size > 0 && trim((string) $r->bed_type) !== '');
        $suitNo = array_filter((array) ($val('not_suitable_for') ?? []), fn ($v) => trim(is_array($v) ? implode(' ', $v) : (string) $v) !== '');
        $lat = trim((string) $val('latitude'));
        $lng = trim((string) $val('longitude'));
        $map = ($lat !== '' && $lng !== '') || trim((string) $val('google_map_url')) !== '';
        $georgian = GeorgiaInfo::isGeorgianService($service);
        $payment = trim((string) (GeorgiaInfo::get()['payment'][(string) $service->slug] ?? ''));
        $seasons = method_exists($service, 'seasonPrices') ? $service->seasonPrices()->count() : 0;

        $items = [
            ['resort', 'Курорт в Грузии («Как добраться», аэропорты, GoTrip, «Поездка в Грузию» — автоматически)', $georgian, true, 'Basic Information → Destination'],
            ['title', 'Название', $title !== '' && ! str_contains($title, self::TODO), true, 'Basic Information → Title'],
            ['description', 'Описание: о санатории, лечение, питание, инфраструктура', self::filled($description), true, 'Basic Information → Description: замените все «[Заполните: …]»'],
            ['gallery', 'Галерея: минимум 5 фото (сейчас ' . $photos . ')', $photos >= 5, true, 'Media → загрузить фото'],
            ['rooms', 'Номера с ценой, площадью (м²) и кроватями (сейчас ' . $roomsDetailed->count() . ' из ' . $rooms->count() . ')', $roomsDetailed->isNotEmpty() && $roomsDetailed->count() === $pricedRooms->count(), true, 'Rooms → Room size (м²), Bed type; вид из окна — в Features номера'],
            ['price', 'Таблица цен: база цены + цена «от»', FromPrice::for($service) !== null, true, 'Цены номеров или Pricing Details; «Цена «от» указана» — с человека / за номер'],
            ['meals', 'Питание', Schema::hasColumn('services', 'meal_plan') ? trim((string) $val('meal_plan')) !== '' : $val('meals_included') !== null, true, 'Pricing Details → «Питание (текст на странице номеров)»'],
            ['treatments', 'Лечение: направления (показания)', $service->diseases->isNotEmpty(), true, 'Diseases → отметить направления лечения'],
            ['procedures', 'Процедуры', $service->treatmentItems->isNotEmpty(), true, 'Treatment items → добавить процедуры'],
            ['contra', 'Противопоказания', $suitNo !== [], true, 'Display Options → «Не подходит / противопоказания»'],
            ['map', 'Карта: координаты или ссылка Google Maps', $map, true, 'Location → Latitude / Longitude'],
            ['seasons', 'Сезонные цены', $seasons > 0, false, 'Pricing Details → Seasons (если цены меняются по сезонам)'],
            ['payment', 'Способы оплаты при заселении (свой текст; иначе — общий)', $payment !== '', false, 'Админ → «🇬🇪 Поездка в Грузию» → оплата по санаторию'],
            ['video', 'Видео', trim((string) ($val('youtube_url') ?: $val('video_url'))) !== '', false, 'Display Options → YouTube'],
            ['pdf', 'PDF прайс-лист', $service->priceLists->isNotEmpty(), false, 'Media → PDF прайс'],
            ['reviews', 'Отзывы (появятся после первых гостей)', (int) $service->activeReviews()->count() > 0, false, 'Отзывы → добавить / одобрить'],
        ];

        return array_map(fn ($i) => ['key' => $i[0], 'label' => $i[1], 'ok' => (bool) $i[2], 'required' => $i[3], 'hint' => $i[4]], $items);
    }

    /** @return list<string> labels of the empty required blocks */
    public static function missing(Service $service, array $override = []): array
    {
        return array_values(array_map(
            fn ($i) => $i['label'],
            array_filter(self::checklist($service, $override), fn ($i) => $i['required'] && ! $i['ok'])
        ));
    }

    /** Georgian destination by id (active or not). */
    public static function isGeorgianDestinationId($id): bool
    {
        $d = $id ? Destination::find((int) $id) : null;

        return $d !== null && GeorgiaInfo::isGeorgianText(trim(($d->country ?? '') . ' ' . ($d->name ?? '')));
    }
}
