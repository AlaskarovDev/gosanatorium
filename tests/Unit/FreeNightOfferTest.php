<?php

namespace Tests\Unit;

use Carbon\Carbon;
use Modules\TourBooking\App\Models\RoomOccupancyPrice;
use Modules\TourBooking\App\Models\Season;
use Modules\TourBooking\App\Models\ServiceFreeNightOffer;
use Modules\TourBooking\App\Models\ServiceRoom;
use Modules\TourBooking\App\Services\RoomPricing;
use Tests\TestCase;

/**
 * «Ночи в подарок» (Sun City 6+1, 8+2, 10+3, 5 Jan – 28 Feb 2027 at high season prices). Runs without a database.
 */
class FreeNightOfferTest extends TestCase
{
    private RoomPricing $pricing;

    protected function setUp(): void
    {
        parent::setUp();
        RoomPricing::setReady(true, false, true);
        $mid = (new Season())->forceFill(['id' => 31, 'service_id' => 9, 'name' => 'Средний', 'start_date' => '2027-01-01', 'end_date' => '2027-05-31', 'percentage' => 0, 'status' => true]);
        $high = (new Season())->forceFill(['id' => 32, 'service_id' => 9, 'name' => 'Высокий', 'start_date' => '2027-06-01', 'end_date' => '2027-10-31', 'percentage' => 0, 'status' => true]);
        $this->pricing = new RoomPricing(collect([$mid, $high]));
        $this->pricing->setStayDiscounts(9, collect());
        $this->pricing->setFreeNightOffers(9, collect(array_map(fn ($o) => new ServiceFreeNightOffer([
            'service_id' => 9, 'start_date' => '2027-01-05', 'end_date' => '2027-02-28', 'pay_nights' => $o[0], 'free_nights' => $o[1], 'price_season_id' => 32, 'status' => true,
        ]), [[6, 1], [8, 2], [10, 3]])));
    }

    protected function tearDown(): void
    {
        RoomPricing::setReady(null, null, null);
        parent::tearDown();
    }

    /** Superior: mid 133/220, high 157/251, child 55 (AZN, to keep the numbers readable). */
    private function room(array $rows = [[31, 1, 133], [31, 2, 220], [31, 0, 55], [32, 1, 157], [32, 2, 251], [32, 0, 55]]): ServiceRoom
    {
        $room = (new ServiceRoom())->forceFill(['id' => 40, 'service_id' => 9, 'price_per_night' => 0, 'discount_price' => 0, 'max_guests' => 3]);
        $room->setRelation('occupancyPrices', collect(array_map(fn ($r) => new RoomOccupancyPrice(['room_id' => 40, 'season_id' => $r[0], 'adults' => $r[1], 'price' => $r[2]]), $rows)));
        $room->setRelation('seasonPrices', collect());
        $room->setRelation('stayTiers', collect());

        return $room;
    }

    private function total(string $in, int $nights, int $adults = 2, int $children = 0, ?ServiceRoom $room = null): array
    {
        return $this->pricing->quote($room ?? $this->room(), Carbon::parse($in), Carbon::parse($in)->addDays($nights), $adults, $children);
    }

    public function test_hotel_example_6_plus_1(): void
    {
        $q = $this->total('2027-01-10', 7);
        $this->assertSame(1506.0, $q['total']); // 6 × 251
        $this->assertSame(1757.0, $q['list_total']);
        $this->assertSame(251.0, $q['stay_discount_amount']);
        $this->assertSame('Акция 6+1: 1 ночь в подарок', $q['free_nights_offer']['label']);
    }

    public function test_8_plus_2_and_10_plus_3_and_nights_in_between(): void
    {
        $this->assertSame(2008.0, $this->total('2027-01-10', 10)['total']); // 8 paid
        $this->assertSame('Акция 8+2: 2 ночи в подарок', $this->total('2027-01-10', 10)['free_nights_offer']['label']);
        $this->assertSame(2510.0, $this->total('2027-01-10', 13)['total']); // 10 paid
        $this->assertSame(1757.0, $this->total('2027-01-10', 8)['total']);  // 6+1 + 1 paid = 7 paid
        $this->assertSame(2761.0, $this->total('2027-01-10', 14)['total']); // 10+3 + 1 paid = 11 paid
    }

    public function test_single_guest_and_child(): void
    {
        $this->assertSame(931.0, $this->total('2027-01-10', 7, 1)['total']);            // 7 × 133 mid < 6 × 157
        $this->assertSame(1836.0, $this->total('2027-01-10', 7, 2, 1)['total']);        // 6 × (251 + 55)
    }

    public function test_no_offer_for_short_stays_or_outside_dates(): void
    {
        $this->assertSame(1320.0, $this->total('2027-01-10', 6)['total']);  // 6 × 220 mid
        $this->assertArrayNotHasKey('free_nights_offer', $this->total('2027-01-02', 7));  // starts before 5 Jan
        $this->assertArrayNotHasKey('free_nights_offer', $this->total('2027-02-25', 7));  // ends after 28 Feb
        $this->assertSame(1506.0, $this->total('2027-02-22', 7)['total']); // last night 28 Feb
    }

    public function test_normal_price_when_cheaper(): void
    {
        // Family suite single: mid 212, high 257 → 7 × 212 = 1484 < 6 × 257 = 1542
        $room = $this->room([[31, 1, 212], [31, 2, 331], [32, 1, 257], [32, 2, 392]]);
        $q = $this->total('2027-01-10', 7, 1, 0, $room);
        $this->assertSame(1484.0, $q['total']);
        $this->assertArrayNotHasKey('free_nights_offer', $q);
    }

    /** Naftalan Central: 6+1 with with_date_discount also gets the 5% date discount; without the flag it does not. */
    public function test_offer_with_date_discount_combines_both(): void
    {
        RoomPricing::setReady(true, true, true);
        $prop = new \ReflectionProperty(RoomPricing::class, 'dateDiscounts');
        $prop->setValue($this->pricing, [9 => collect([new \Modules\TourBooking\App\Models\ServiceDateDiscount([
            'service_id' => 9, 'start_date' => '2027-01-01', 'end_date' => '2027-01-31', 'percentage' => 5, 'status' => true,
        ])])]);
        $offer = fn (bool $with) => collect([new ServiceFreeNightOffer([
            'service_id' => 9, 'start_date' => '2027-01-05', 'end_date' => '2027-02-28', 'pay_nights' => 6, 'free_nights' => 1,
            'price_season_id' => 32, 'with_date_discount' => $with, 'status' => true,
        ])]);

        $this->pricing->setFreeNightOffers(9, $offer(true));
        $q = $this->total('2027-01-10', 7);
        $this->assertSame(1430.7, $q['total']);        // 6 paid nights × 251 × 0.95
        $this->assertSame(1757.0, $q['list_total']);
        $this->assertTrue($q['date_discount']);
        $this->assertSame('Акция 6+1: 1 ночь в подарок', $q['free_nights_offer']['label']);

        $this->pricing->setFreeNightOffers(9, $offer(false));
        $q = $this->total('2027-01-10', 7);              // offer 1506 without the 5% is dearer than the
        $this->assertSame(1463.0, $q['total']);          // normal stay 7 × 220 × 0.95, so the normal price wins
        $this->assertArrayNotHasKey('free_nights_offer', $q);
    }
}
