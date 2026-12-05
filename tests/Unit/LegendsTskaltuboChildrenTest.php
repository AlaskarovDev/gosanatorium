<?php

namespace Tests\Unit;

use Carbon\Carbon;
use Modules\TourBooking\App\Models\RoomChildPrice;
use Modules\TourBooking\App\Models\RoomStayTier;
use Modules\TourBooking\App\Models\Season;
use Modules\TourBooking\App\Models\ServiceRoom;
use Modules\TourBooking\App\Services\RoomPricing;
use Tests\TestCase;

/** Legends Tskaltubo «Full Healthcare» 3–6 / 7+ nights, children by age and extra bed (migration 2026_12_05_200000). */
class LegendsTskaltuboChildrenTest extends TestCase
{
    private RoomPricing $pricing;

    private object $migration;

    /** season id => [level, column] */
    private array $seasonMap = [];

    private int $nextId = 1;

    protected function setUp(): void
    {
        parent::setUp();
        RoomPricing::setReady(false, false, true, true);
        $this->migration = require base_path('Modules/TourBooking/Database/migrations/2026_12_05_200000_legends_tskaltubo_full_healthcare_3_6_nights_children.php');
        $old = require base_path('Modules/TourBooking/Database/migrations/2026_12_05_160000_legends_tskaltubo_full_healthcare_7_nights.php');
        $seasons = [];
        foreach ($old::SEASONS as $i => [, , $from, $to]) {
            $seasons[] = (new Season())->forceFill(['id' => $i + 1, 'service_id' => 9, 'start_date' => $from, 'end_date' => $to, 'percentage' => 0, 'status' => true]);
            $this->seasonMap[$i + 1] = $this->migration::SEASONS[$from];
        }
        $this->pricing = new RoomPricing(collect($seasons));
        $this->pricing->today = Carbon::parse('2026-12-05');
        $this->pricing->setStayDiscounts(9, collect());
    }

    protected function tearDown(): void
    {
        RoomPricing::setReady(null, null, null);
        parent::tearDown();
    }

    /** Same rows as the migration's up(). */
    private function room(string $type): ServiceRoom
    {
        $m = $this->migration;
        $capacity = $m::PRICES[$type][0];
        $max = $m::maxGuests($capacity);
        $id = $this->nextId++;
        $tiers = $children = [];
        foreach (['base' => $m::BASE] + $this->seasonMap as $key => [$level, $column]) {
            foreach ($m::TIERS as $tier => [$min, $maxN, $index]) {
                $roomPrice = $m::PRICES[$type][$index][$level];
                foreach ($m::row($capacity, $max, $roomPrice) as $adults => $price) {
                    if ($price !== '') {
                        $tiers[] = new RoomStayTier(['room_id' => $id, 'season_id' => $key === 'base' ? null : $key, 'adults' => $adults, 'min_nights' => $min, 'max_nights' => $maxN, 'price' => $price]);
                    }
                }
                foreach ($m::childBands($tier, $column, $roomPrice) as [$from, $to, $price]) {
                    $children[] = new RoomChildPrice(['room_id' => $id, 'season_id' => $key === 'base' ? null : $key, 'age_from' => $from, 'age_to' => $to, 'min_nights' => $min, 'max_nights' => $maxN, 'price' => $price]);
                }
            }
        }
        $room = (new ServiceRoom())->forceFill(['id' => $id, 'service_id' => 9, 'price_per_night' => 0, 'discount_price' => 0, 'max_guests' => $max, 'base_price_for' => $capacity]);
        $room->setRelation('occupancyPrices', collect());
        $room->setRelation('seasonPrices', collect());
        $room->setRelation('stayTiers', collect($tiers));
        $room->setRelation('childPrices', collect($children));

        return $room;
    }

    private function quote(string $type, string $in, int $nights, int $adults, array $ages = [], ?int $children = null): ?array
    {
        return $this->pricing->quote($this->room($type), Carbon::parse($in), Carbon::parse($in)->addDays($nights), $adults, $children ?? count($ages), $ages);
    }

    public function test_3_to_6_nights(): void
    {
        $this->assertEqualsWithDelta(5 * 135, $this->quote('standard', '2027-04-01', 5, 2)['total'], 0.001);      // low
        $this->assertEqualsWithDelta(3 * 151, $this->quote('standard', '2027-06-05', 3, 2)['total'], 0.001);      // mid
        $this->assertEqualsWithDelta(6 * 159, $this->quote('standard', '2027-07-10', 6, 2)['total'], 0.001);      // high
        $this->assertEqualsWithDelta(4 * 93, $this->quote('single', '2027-02-01', 4, 1)['total'], 0.001);
        $this->assertEqualsWithDelta(3 * 135 * 0.85, $this->quote('standard', '2027-04-01', 3, 1)['total'], 0.001);
        $this->assertEqualsWithDelta(6 * 283, $this->quote('quadruple', '2027-08-01', 6, 4)['total'], 0.001);
        $this->assertEqualsWithDelta(3 * 224, $this->quote('suite', '2027-12-26', 3, 2)['total'], 0.001);
        $this->assertEqualsWithDelta(7 * 119, $this->quote('standard', '2027-04-01', 7, 2)['total'], 0.001);      // 7+ unchanged
        $this->assertNull($this->quote('standard', '2027-04-01', 2, 2));                                         // 1–2 nights: on request
    }

    public function test_extra_bed_for_an_adult(): void
    {
        $this->assertEqualsWithDelta(7 * 119 * 1.5, $this->quote('standard', '2027-04-01', 7, 3)['total'], 0.001);
        $this->assertEqualsWithDelta(4 * 162 * 1.5, $this->quote('balcony', '2027-06-10', 4, 3)['total'], 0.001);
        $this->assertNull($this->quote('triple', '2027-04-01', 7, 4));
    }

    public function test_children_by_age(): void
    {
        // 2 adults + child 4: free, no bed
        $q = $this->quote('standard', '2027-06-05', 7, 2, [4]);
        $this->assertTrue($q['child_priced']);
        $this->assertEqualsWithDelta(7 * 133, $q['total'], 0.001);
        // 2 adults + child 8 on an extra bed: 7+ June $12, 3–6 June $15
        $this->assertEqualsWithDelta(7 * (133 + 12), $this->quote('standard', '2027-06-05', 7, 2, [8])['total'], 0.001);
        $this->assertEqualsWithDelta(5 * (151 + 15), $this->quote('standard', '2027-06-05', 5, 2, [8])['total'], 0.001);
        // child 13: 7+ high $18, 3–6 low $20
        $this->assertEqualsWithDelta(7 * (140 + 18), $this->quote('standard', '2027-07-05', 7, 2, [13])['total'], 0.001);
        $this->assertEqualsWithDelta(3 * (135 + 20), $this->quote('standard', '2027-04-05', 3, 2, [13])['total'], 0.001);
        // child 16 = adult extra bed 50 %
        $this->assertEqualsWithDelta(7 * 119 * 1.5, $this->quote('standard', '2027-04-05', 7, 2, [16])['total'], 0.001);
        // 7+ nights, 7 Jan – 31 May, child 6–11: «—» in the price list → manager
        $q = $this->quote('standard', '2027-04-05', 10, 2, [8]);
        $this->assertFalse($q['child_priced']);
        $this->assertEqualsWithDelta(10 * 119, $q['total'], 0.001);
        // same child in October: $11
        $this->assertEqualsWithDelta(7 * (119 + 11), $this->quote('standard', '2027-10-05', 7, 2, [8])['total'], 0.001);
    }

    public function test_children_fill_free_beds_of_the_room(): void
    {
        // 1 adult + child 8 in a double: full room price, no 85 %, no extra bed
        $q = $this->quote('standard', '2027-06-05', 7, 1, [8]);
        $this->assertTrue($q['child_priced']);
        $this->assertEqualsWithDelta(7 * 133, $q['total'], 0.001);
        // 1 adult + child 3: single use 85 %
        $this->assertEqualsWithDelta(7 * 133 * 0.85, $this->quote('standard', '2027-06-05', 7, 1, [3])['total'], 0.001);
        // triple, 2 adults + child 10: the room price covers 3 persons
        $this->assertEqualsWithDelta(7 * 186, $this->quote('triple', '2027-06-05', 7, 2, [10])['total'], 0.001);
        // quadruple, 2 adults + 2 children (4, 12): 3 persons in beds = room price
        $this->assertEqualsWithDelta(5 * 241, $this->quote('quadruple', '2027-03-01', 5, 2, [4, 12])['total'], 0.001);
        // 1 adult + 2 children (8, 13) in a double: 13 takes the room bed, 8 the extra bed ($12 June 7+)
        $this->assertEqualsWithDelta(7 * (133 + 12), $this->quote('standard', '2027-06-05', 7, 1, [8, 13])['total'], 0.001);
    }

    public function test_without_ages_child_price_is_on_request(): void
    {
        $q = $this->quote('standard', '2027-06-05', 7, 2, [], 1);
        $this->assertFalse($q['child_priced']);
        $this->assertEqualsWithDelta(7 * 133, $q['total'], 0.001);
    }

    public function test_note_replaces_the_7_nights_note(): void
    {
        $old = require base_path('Modules/TourBooking/Database/migrations/2026_12_05_160000_legends_tskaltubo_full_healthcare_7_nights.php');
        $html = '<h3>Сезон 3</h3><table></table>' . $old::noteHtml() . '<h3>Почему</h3>';
        $out = $this->migration::replaceNote($html);
        $this->assertSame('<h3>Сезон 3</h3><table></table>' . $this->migration::noteHtml() . '<h3>Почему</h3>', $out);
        $this->assertSame($out, $this->migration::replaceNote($out));
        $this->assertStringContainsString('3–6 ночей', $out);
    }
}
