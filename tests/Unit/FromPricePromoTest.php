<?php

namespace Tests\Unit;

use Carbon\Carbon;
use Modules\TourBooking\App\Models\Season;
use Modules\TourBooking\App\Models\Service;
use Modules\TourBooking\App\Models\ServiceDateDiscount;
use Modules\TourBooking\App\Models\ServiceRoom;
use Modules\TourBooking\App\Services\FromPrice;
use Modules\TourBooking\App\Services\RoomPricing;
use Tests\TestCase;

/**
 * «от $X» with promotions (08.12.2026): date discounts lower the from price. Runs without a database.
 */
class FromPricePromoTest extends TestCase
{
    private RoomPricing $pricing;

    protected function setUp(): void
    {
        parent::setUp();
        RoomPricing::setReady(false, false, false, false);
        $winter = (new Season())->forceFill(['id' => 1, 'name' => 'Зима', 'start_date' => '2026-12-01', 'end_date' => '2027-02-28', 'percentage' => 0, 'status' => true]);
        $summer = (new Season())->forceFill(['id' => 2, 'name' => 'Лето', 'start_date' => '2027-03-01', 'end_date' => '2027-11-30', 'percentage' => 50, 'status' => true]);
        $this->pricing = new RoomPricing(collect([$winter, $summer]));
    }

    protected function tearDown(): void
    {
        RoomPricing::setReady(null, null, null, null);
        parent::tearDown();
    }

    private function room(float $price): ServiceRoom
    {
        $room = (new ServiceRoom())->forceFill(['id' => 1, 'service_id' => 7, 'price_per_night' => $price, 'discount_price' => 0, 'max_guests' => 1]);
        $room->setRelation('occupancyPrices', collect());
        $room->setRelation('seasonPrices', collect());

        return $room;
    }

    private function discount(string $from, string $to, float $pct): ServiceDateDiscount
    {
        return (new ServiceDateDiscount())->forceFill(['service_id' => 7, 'start_date' => $from, 'end_date' => $to, 'percentage' => $pct, 'status' => true]);
    }

    private function promoMin(array $discounts, string $from = '2026-12-08', string $to = '2027-12-08'): ?float
    {
        $m = new \ReflectionMethod(FromPrice::class, 'promoMin');
        $m->setAccessible(true);

        return $m->invoke(null, $this->pricing, [$this->room(100)], 7, Carbon::parse($from), Carbon::parse($to), FromPrice::BASIS_PERSON, collect($discounts));
    }

    public function test_promotion_lowers_price_of_its_dates(): void
    {
        $this->assertEqualsWithDelta(85.0, $this->promoMin([$this->discount('2026-12-08', '2026-12-30', 15)]), 0.001);
    }

    public function test_promotion_uses_season_price_of_its_dates(): void
    {
        // Summer price 150, −10% → 135.
        $this->assertEqualsWithDelta(135.0, $this->promoMin([$this->discount('2027-06-01', '2027-06-30', 10)]), 0.001);
    }

    public function test_no_promotion_no_price(): void
    {
        $this->assertNull($this->promoMin([]));
    }

    public function test_promotion_outside_period_is_ignored(): void
    {
        $this->assertNull($this->promoMin([$this->discount('2026-12-01', '2026-12-30', 15)], '2027-01-01', '2027-01-31'));
    }

    public function test_admin_price_takes_biggest_percent(): void
    {
        $service = (new Service())->forceFill(['id' => 7, 'is_per_person' => 0, 'discount_price' => null, 'full_price' => 200]);
        $price = FromPrice::promoAdminPrice($service, collect([$this->discount('2026-12-08', '2026-12-30', 15), $this->discount('2027-01-15', '2027-02-28', 10)]));
        $this->assertEqualsWithDelta(170.0, $price, 0.001);
        $this->assertEqualsWithDelta(200.0, FromPrice::promoAdminPrice($service, collect()), 0.001);
    }
}
