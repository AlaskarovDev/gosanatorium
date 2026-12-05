<?php

namespace Tests\Unit;

use Carbon\Carbon;
use Modules\TourBooking\App\Models\RoomStayTier;
use Modules\TourBooking\App\Models\Season;
use Modules\TourBooking\App\Models\ServiceRoom;
use Modules\TourBooking\App\Services\RoomPricing;
use Tests\TestCase;

/** Legends Tskaltubo «Full Healthcare · 7+ nights» (migration 2026_12_05_160000): USD per room, 7+ nights only. */
class LegendsTskaltuboPricesTest extends TestCase
{
    private RoomPricing $pricing;

    private object $migration;

    private int $nextId = 1;

    protected function setUp(): void
    {
        parent::setUp();
        RoomPricing::setReady(false, false, true);
        $this->migration = require base_path('Modules/TourBooking/Database/migrations/2026_12_05_160000_legends_tskaltubo_full_healthcare_7_nights.php');
        $seasons = [];
        foreach ($this->migration::SEASONS as $i => [, , $from, $to]) {
            $seasons[] = (new Season())->forceFill(['id' => $i + 1, 'service_id' => 9, 'start_date' => $from, 'end_date' => $to, 'percentage' => 0, 'status' => true]);
        }
        $this->pricing = new RoomPricing(collect($seasons));
        $this->pricing->today = Carbon::parse('2026-12-05');
    }

    protected function tearDown(): void
    {
        RoomPricing::setReady(null, null, null);
        parent::tearDown();
    }

    private function room(string $type, int $maxGuests): ServiceRoom
    {
        [$capacity, $prices] = $this->migration::PRICES[$type];
        $limit = min($capacity, $maxGuests);
        $rows = ['base' => $this->migration::row($capacity, $limit, $prices[0])];
        foreach ($this->migration::SEASONS as $i => [$level]) {
            $rows[$i + 1] = $this->migration::row($capacity, $limit, $prices[$level]);
        }
        $id = $this->nextId++;
        $tiers = [];
        foreach ($rows as $key => $row) {
            foreach ($row as $adults => $price) {
                if ($price !== '') {
                    $tiers[] = new RoomStayTier(['room_id' => $id, 'season_id' => $key === 'base' ? null : $key, 'adults' => $adults, 'min_nights' => 7, 'max_nights' => null, 'price' => $price]);
                }
            }
        }
        $room = (new ServiceRoom())->forceFill(['id' => $id, 'service_id' => 9, 'price_per_night' => 0, 'discount_price' => 0, 'max_guests' => $maxGuests]);
        $room->setRelation('occupancyPrices', collect());
        $room->setRelation('seasonPrices', collect());
        $room->setRelation('stayTiers', collect($tiers));
        $this->pricing->setStayDiscounts(9, collect());

        return $room;
    }

    private function total(string $type, int $max, string $in, int $nights, int $adults): ?float
    {
        $q = $this->pricing->quote($this->room($type, $max), Carbon::parse($in), Carbon::parse($in)->addDays($nights), $adults, 0);

        return $q ? $q['total'] : null;
    }

    public function test_room_types_by_name(): void
    {
        $this->assertSame('deluxe_balcony', $this->migration::typeOf(1, 'Двухместный делюкс TWN/DBL с балконом'));
        $this->assertSame('suite', $this->migration::typeOf(1, 'Двухместний люкс с балконом'));
        $this->assertSame('deluxe', $this->migration::typeOf(1, 'Двухместний делюкс номер'));
        $this->assertSame('balcony', $this->migration::typeOf(1, 'Двухместний номер с балконом'));
        $this->assertSame('standard', $this->migration::typeOf(1, 'Стандартный двухместний номер'));
        $this->assertSame('single', $this->migration::typeOf(1, 'Одноместный стандартный номер'));
        $this->assertSame('triple', $this->migration::typeOf(1, 'Трехместная комната'));
        $this->assertSame('quadruple', $this->migration::typeOf(1, 'Четырехместный номер «Стандарт»'));
        $this->assertSame('suite', $this->migration::typeOf(223, 'x'));
    }

    public function test_seasons_and_occupancy(): void
    {
        $this->assertEqualsWithDelta(7 * 119, $this->total('standard', 2, '2027-04-01', 7, 2), 0.001);     // low
        $this->assertEqualsWithDelta(10 * 133, $this->total('standard', 2, '2027-06-05', 10, 2), 0.001);   // mid
        $this->assertEqualsWithDelta(7 * 140, $this->total('standard', 2, '2027-07-10', 7, 2), 0.001);     // high
        $this->assertEqualsWithDelta(7 * 101.15, $this->total('standard', 2, '2027-04-01', 7, 1), 0.001);  // 85 %
        $this->assertEqualsWithDelta(7 * 82, $this->total('single', 1, '2027-02-01', 7, 1), 0.001);
        $this->assertEqualsWithDelta(7 * 235, $this->total('quadruple', 4, '2027-09-05', 7, 4), 0.001);
        $this->assertEqualsWithDelta(7 * 167, $this->total('triple', 3, '2027-03-01', 7, 2), 0.001);
        $this->assertEqualsWithDelta(7 * 199, $this->total('suite', 2, '2027-08-01', 7, 2), 0.001);
        $this->assertEqualsWithDelta(7 * 151, $this->total('deluxe_balcony', 2, '2027-03-01', 7, 2), 0.001);
        $this->assertNull($this->total('standard', 2, '2027-04-01', 7, 3));
        $this->assertNull($this->total('triple', 3, '2027-04-01', 7, 1));
    }

    public function test_new_year_and_season_change(): void
    {
        // 20.12–27.12.2026: 5 low nights (20–24) + 2 high nights (25, 26)
        $this->assertEqualsWithDelta(5 * 119 + 2 * 140, $this->total('standard', 2, '2026-12-20', 7, 2), 0.001);
        // 03.01–10.01.2027: 4 high nights (3–6) + 3 low nights (7–9)
        $this->assertEqualsWithDelta(4 * 140 + 3 * 119, $this->total('standard', 2, '2027-01-03', 7, 2), 0.001);
    }

    public function test_less_than_7_nights_is_on_request(): void
    {
        $this->assertNull($this->total('standard', 2, '2027-04-01', 6, 2));
        $this->assertNull($this->total('single', 1, '2027-04-01', 3, 1));
    }

    public function test_description_fixes(): void
    {
        $cell = fn ($name, $p) => '<tr><td class="x">' . $name . '</td>' . "\n" . '<td class="x" style="text-align: center;">' . $p . '$</td></tr>';
        $build = fn (array $s1, array $s2, array $s3) => '<h3>Сезон 1 — Низкий</h3><table>' . $cell('Двухместный Делюкс TWN/DBL с балконом', $s1[0]) . $cell('Двухместный Люкс с балконом', $s1[1]) . '</table>'
            . '<h3>Сезон 2 — Средний</h3><table>' . $cell('Двухместный Делюкс TWN/DBL с балконом', $s2[0]) . $cell('Двухместный Люкс с балконом', $s2[1]) . $cell('Четырёхместный Стандарт', $s2[2]) . '</table>'
            . '<h3>Сезон 3 — Высокий</h3><table>' . $cell('Двухместный Делюкс TWN/DBL с балконом', $s3[0]) . $cell('Двухместный Люкс с балконом', $s3[1]) . '</table>';
        $out = $this->migration::fixDescription($build([169, 151], [189, 169, 180], [199, 178]) . '<h3>Почему</h3>');
        $this->assertSame($build([151, 169], [169, 189, 235], [178, 199]) . $this->migration::noteHtml() . '<h3>Почему</h3>', $out);
        $this->assertSame($out, $this->migration::fixDescription($out)); // idempotent
    }
}
