<?php

namespace Tests\Unit;

use Carbon\Carbon;
use Modules\TourBooking\App\Models\RoomOccupancyPrice;
use Modules\TourBooking\App\Models\Season;
use Modules\TourBooking\App\Models\ServiceFreeNightOffer;
use Modules\TourBooking\App\Models\ServiceRoom;
use Modules\TourBooking\App\Services\FromPrice;
use Modules\TourBooking\App\Services\RoomPricing;
use Tests\TestCase;

/**
 * «Когда ехать выгоднее?» counts «ночи в подарок» (Karvan 6+1, 10+2 until 28.02.2027). Runs without a database.
 */
class FromPriceOfferTest extends TestCase
{
    private RoomPricing $pricing;

    protected function setUp(): void
    {
        parent::setUp();
        RoomPricing::setReady(true, false, true);
        $year = (new Season())->forceFill(['id' => 51, 'service_id' => 5, 'name' => 'Год', 'start_date' => '2026-12-01', 'end_date' => '2027-12-31', 'percentage' => 0, 'status' => true]);
        $this->pricing = new RoomPricing(collect([$year]));
        $this->pricing->setStayDiscounts(5, collect());
        $this->pricing->setFreeNightOffers(5, $this->offers());
    }

    protected function tearDown(): void
    {
        RoomPricing::setReady(null, null, null);
        parent::tearDown();
    }

    private function offers()
    {
        return collect(array_map(fn ($o) => (new ServiceFreeNightOffer())->forceFill([
            'service_id' => 5, 'start_date' => Carbon::parse('2026-12-08'), 'end_date' => Carbon::parse('2027-02-28'),
            'pay_nights' => $o[0], 'free_nights' => $o[1], 'price_season_id' => null, 'with_date_discount' => false, 'status' => true,
        ]), [[6, 1], [10, 2]]));
    }

    private function room(): ServiceRoom
    {
        $room = (new ServiceRoom())->forceFill(['id' => 60, 'service_id' => 5, 'price_per_night' => 0, 'discount_price' => 0, 'max_guests' => 3]);
        $room->setRelation('occupancyPrices', collect(array_map(fn ($r) => new RoomOccupancyPrice(['room_id' => 60, 'season_id' => 51, 'adults' => $r[0], 'price' => $r[1]]), [[1, 70], [2, 112]])));
        $room->setRelation('seasonPrices', collect());
        $room->setRelation('stayTiers', collect());

        return $room;
    }

    private function offerMin(string $from, string $to, string $basis = FromPrice::BASIS_PERSON): ?float
    {
        $m = new \ReflectionMethod(FromPrice::class, 'offerMin');
        $m->setAccessible(true);

        return $m->invoke(null, $this->pricing, [$this->room()], Carbon::parse($from), Carbon::parse($to), $basis, 7, $this->offers());
    }

    public function test_6_plus_1_lowers_the_month_price(): void
    {
        $this->assertEqualsWithDelta(60.0, $this->offerMin('2027-01-01', '2027-01-31'), 0.01);   // 6 × 70 / 7
        $this->assertEqualsWithDelta(96.0, $this->offerMin('2027-01-01', '2027-01-31', FromPrice::BASIS_ROOM), 0.01); // 6 × 112 / 7
    }

    public function test_stay_must_end_inside_the_offer(): void
    {
        $this->assertNotNull($this->offerMin('2027-02-01', '2027-02-28'));   // 1–8 Feb
        $this->assertNull($this->offerMin('2027-02-25', '2027-02-28'));      // 25 Feb + 7 nights ends in March
        $this->assertNull($this->offerMin('2027-03-01', '2027-03-31'));
    }
}
