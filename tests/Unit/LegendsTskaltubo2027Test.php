<?php

namespace Tests\Unit;

use Carbon\Carbon;
use Modules\TourBooking\App\Models\RoomChildPrice;
use Modules\TourBooking\App\Models\RoomStayTier;
use Modules\TourBooking\App\Models\Season;
use Modules\TourBooking\App\Models\ServiceRoom;
use Modules\TourBooking\App\Services\RoomPricing;
use Tests\TestCase;

/** Legends Tskaltubo «Full Healthcare» 7+ nights, price list 2027 (migration 2026_12_25_160000). */
class LegendsTskaltubo2027Test extends TestCase
{
    private RoomPricing $pricing;

    private object $migration;

    private object $children2026;

    /** season id => [from, 2026 [level, column], 2027 level|null] */
    private array $seasonMap = [];

    private int $nextId = 1;

    protected function setUp(): void
    {
        parent::setUp();
        RoomPricing::setReady(false, false, true, true);
        $this->migration = require base_path('Modules/TourBooking/Database/migrations/2026_12_25_160000_legends_tskaltubo_full_healthcare_7_nights_2027.php');
        $this->children2026 = require base_path('Modules/TourBooking/Database/migrations/2026_12_05_200000_legends_tskaltubo_full_healthcare_3_6_nights_children.php');
        $first = require base_path('Modules/TourBooking/Database/migrations/2026_12_05_160000_legends_tskaltubo_full_healthcare_7_nights.php');

        $seasons = [];
        foreach ($first::SEASONS as $i => [, , $from, $to]) {
            $old = $this->children2026::SEASONS[$from];
            foreach ($this->migration::MOVES as [$oldFrom, $oldTo, $newFrom, $newTo]) {
                if ($oldFrom === $from && $oldTo === $to) {
                    [$from, $to] = [$newFrom, $newTo];
                }
            }
            $level2027 = str_starts_with($from, '2027') ? ($this->migration::SEASONS_2027[$from] ?? null) : null;
            $seasons[] = (new Season())->forceFill(['id' => $i + 1, 'service_id' => 9, 'start_date' => $from, 'end_date' => $to, 'percentage' => 0, 'status' => true]);
            $this->seasonMap[$i + 1] = [$from, $old, $level2027];
        }
        $this->pricing = new RoomPricing(collect($seasons));
        $this->pricing->today = Carbon::parse('2026-12-25');
        $this->pricing->setStayDiscounts(9, collect());
    }

    protected function tearDown(): void
    {
        RoomPricing::setReady(null, null, null);
        parent::tearDown();
    }

    /** Rows after both migrations: 3–6 tier and 2026 seasons from 2026_12_05_200000, 7+ tier of 2027 seasons from the new one. */
    private function room(string $type): ServiceRoom
    {
        $old = $this->children2026;
        $new = $this->migration;
        $capacity = $old::PRICES[$type][0];
        $max = $old::maxGuests($capacity);
        $id = $this->nextId++;
        $tiers = $children = [];
        $add = function (?int $seasonId, int $min, ?int $maxN, array $row, array $bands) use ($id, &$tiers, &$children) {
            foreach ($row as $adults => $price) {
                if ($price !== '') {
                    $tiers[] = new RoomStayTier(['room_id' => $id, 'season_id' => $seasonId, 'adults' => $adults, 'min_nights' => $min, 'max_nights' => $maxN, 'price' => $price]);
                }
            }
            foreach ($bands as [$from, $to, $price]) {
                $children[] = new RoomChildPrice(['room_id' => $id, 'season_id' => $seasonId, 'age_from' => $from, 'age_to' => $to, 'min_nights' => $min, 'max_nights' => $maxN, 'price' => $price]);
            }
        };
        foreach ($this->seasonMap as $seasonId => [, [$level, $column], $level2027]) {
            foreach ($old::TIERS as $tier => [$min, $maxN, $index]) {
                if ($tier === '7+' && $level2027 !== null) {
                    $price = $new::PRICES[$type][1][$level2027];
                    $add($seasonId, $min, $maxN, $new::row($capacity, $max, $price), $new::childBands($price));
                    continue;
                }
                $price = $old::PRICES[$type][$index][$level];
                $add($seasonId, $min, $maxN, $old::row($capacity, $max, $price), $old::childBands($tier, $column, $price));
            }
        }
        $room = (new ServiceRoom())->forceFill(['id' => $id, 'service_id' => 9, 'price_per_night' => 0, 'discount_price' => 0, 'max_guests' => $max, 'base_price_for' => $capacity]);
        $room->setRelation('occupancyPrices', collect());
        $room->setRelation('seasonPrices', collect());
        $room->setRelation('stayTiers', collect($tiers));
        $room->setRelation('childPrices', collect($children));

        return $room;
    }

    private function quote(string $type, string $in, int $nights, int $adults, array $ages = []): ?array
    {
        return $this->pricing->quote($this->room($type), Carbon::parse($in), Carbon::parse($in)->addDays($nights), $adults, count($ages), $ages);
    }

    public function test_all_rooms_all_2027_seasons_match_the_price_list(): void
    {
        $list = [ // 7+ nights sheet: 05.01–31.05, 01.06–30.06, 01.07–31.08, 01.09–30.09, 01.10–25.12, 25.12–05.01
            'single' => [98, 109, 115, 109, 98, 115], 'standard' => [136, 152, 160, 152, 136, 160],
            'triple' => [183, 204, 215, 204, 183, 215], 'quadruple' => [227, 254, 267, 254, 227, 267],
            'balcony' => [146, 163, 172, 163, 146, 172], 'deluxe' => [162, 181, 190, 181, 162, 190],
            'deluxe_balcony' => [168, 188, 198, 188, 168, 198], 'suite' => [186, 208, 219, 208, 186, 219],
        ];
        $dates = ['2027-02-01', '2027-06-05', '2027-07-10', '2027-09-05', '2027-10-05', '2027-12-26'];
        foreach ($list as $type => $prices) {
            $adults = $this->migration::PRICES[$type][0] === 1 ? 1 : 2;
            foreach ($dates as $i => $in) {
                $this->assertEqualsWithDelta(7 * $prices[$i], $this->quote($type, $in, 7, $adults)['total'], 0.001, "$type $in");
            }
        }
    }

    public function test_season_boundaries(): void
    {
        // 25.12.2026 – 04.01.2027: 2026 high season prices; 05.01.2027 on: 2027 low
        $this->assertEqualsWithDelta(7 * 140, $this->quote('standard', '2026-12-26', 7, 2)['total'], 0.001);
        $this->assertEqualsWithDelta(7 * 136, $this->quote('standard', '2027-01-05', 7, 2)['total'], 0.001);
        $this->assertEqualsWithDelta(2 * 140 + 5 * 136, $this->quote('standard', '2027-01-03', 7, 2)['total'], 0.001);
        // 2027: night of 30.06 mid, 01.07 high; 24.12 low, 25.12 high
        $this->assertEqualsWithDelta(152 + 6 * 160, $this->quote('standard', '2027-06-30', 7, 2)['total'], 0.001);
        $this->assertEqualsWithDelta(136 + 6 * 160, $this->quote('standard', '2027-12-24', 7, 2)['total'], 0.001);
    }

    public function test_adults(): void
    {
        $this->assertEqualsWithDelta(7 * 136 * 0.85, $this->quote('standard', '2027-03-01', 7, 1)['total'], 0.001);     // single use 85 %
        $this->assertEqualsWithDelta(7 * 136 * 1.3, $this->quote('standard', '2027-03-01', 7, 3)['total'], 0.001);      // adult extra bed 30 %
        $this->assertEqualsWithDelta(7 * 198 * 1.3, $this->quote('deluxe_balcony', '2027-08-01', 7, 3)['total'], 0.001);
        $this->assertEqualsWithDelta(7 * 215, $this->quote('triple', '2027-08-01', 7, 3)['total'], 0.001);
        $this->assertEqualsWithDelta(7 * 267, $this->quote('quadruple', '2027-08-01', 7, 4)['total'], 0.001);
        $this->assertNull($this->quote('triple', '2027-08-01', 7, 4));
    }

    public function test_children(): void
    {
        $this->assertEqualsWithDelta(7 * 136, $this->quote('standard', '2027-03-01', 7, 2, [4])['total'], 0.001);        // under 6 free
        $q = $this->quote('standard', '2027-03-01', 7, 2, [8]);                                                         // was «on request»
        $this->assertTrue($q['child_priced']);
        $this->assertEqualsWithDelta(7 * (136 + 15), $q['total'], 0.001);
        $this->assertEqualsWithDelta(7 * (160 + 15), $this->quote('standard', '2027-07-10', 7, 2, [8])['total'], 0.001);
        $this->assertEqualsWithDelta(7 * (152 + 20), $this->quote('standard', '2027-06-05', 7, 2, [13])['total'], 0.001);
        $this->assertEqualsWithDelta(7 * 136 * 1.3, $this->quote('standard', '2027-03-01', 7, 2, [16])['total'], 0.001); // 16–17 = adult extra bed
        $this->assertEqualsWithDelta(7 * 204, $this->quote('triple', '2027-06-05', 7, 2, [10])['total'], 0.001);         // free bed of the room
    }

    public function test_3_to_6_nights_unchanged(): void
    {
        $this->assertEqualsWithDelta(5 * 135, $this->quote('standard', '2027-04-01', 5, 2)['total'], 0.001);
        $this->assertEqualsWithDelta(5 * (151 + 15), $this->quote('standard', '2027-06-05', 5, 2, [8])['total'], 0.001);
        $this->assertEqualsWithDelta(4 * 135 * 1.5, $this->quote('standard', '2027-04-01', 4, 3)['total'], 0.001);
    }

    public function test_description(): void
    {
        $cell = fn (string $room, int $price) => '<tr><td class="a">' . $room . '</td><td class="b" style="x">' . $price . '$</td></tr>';
        $html = '<h3>🗓️ Сезон 1 — Низкий</h3><p><strong>07 янв – 31 май | 01 окт – 25 дек</strong></p><table>'
            . $cell('Двухместный Стандарт', 119) . $cell('Двухместный Делюкс', 145) . $cell('Двухместный Делюкс TWN/DBL с балконом', 151) . '</table>'
            . '<h3>🗓️ Сезон 3 — Высокий</h3><p><strong>01 июл – 31 авг | 25 дек – 07 янв</strong></p><table>'
            . $cell('Четырёхместный Стандарт', 247) . '</table>'
            . $this->children2026::noteHtml() . '<h3>Почему</h3>';
        $out = $this->migration::fixDescription($html);
        $this->assertStringContainsString('05 янв – 31 май | 01 окт – 25 дек 2027', $out);
        $this->assertStringContainsString('25 дек 2027 – 05 янв 2028', $out);
        $this->assertStringContainsString('>Двухместный Стандарт</td><td class="b" style="x">136$</td>', $out);
        $this->assertStringContainsString('>Двухместный Делюкс</td><td class="b" style="x">162$</td>', $out);
        $this->assertStringContainsString('>Двухместный Делюкс TWN/DBL с балконом</td><td class="b" style="x">168$</td>', $out);
        $this->assertStringContainsString('>Четырёхместный Стандарт</td><td class="b" style="x">267$</td>', $out);
        $this->assertStringContainsString($this->migration::noteHtml() . '<h3>Почему</h3>', $out);
        $this->assertStringNotContainsString('по запросу', $out);
        $this->assertSame($out, $this->migration::fixDescription($out));
    }
}
