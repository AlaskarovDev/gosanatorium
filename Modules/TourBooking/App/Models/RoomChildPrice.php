<?php

declare(strict_types=1);

namespace Modules\TourBooking\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Price of one child per night by age: room, season (null = base), age range (whole years, inclusive)
 * and a range of nights of the whole booking (max_nights null = no limit).
 * price 0 = free (the child does not take a bed); price null = price on request (manager).
 *
 * @property int $room_id
 * @property int|null $season_id
 * @property int $age_from
 * @property int $age_to
 * @property int $min_nights
 * @property int|null $max_nights
 * @property float|null $price
 */
final class RoomChildPrice extends Model
{
    protected $table = 'room_child_prices';

    protected $fillable = ['room_id', 'season_id', 'age_from', 'age_to', 'min_nights', 'max_nights', 'price'];

    protected $casts = [
        'room_id'    => 'integer',
        'season_id'  => 'integer',
        'age_from'   => 'integer',
        'age_to'     => 'integer',
        'min_nights' => 'integer',
        'max_nights' => 'integer',
        'price'      => 'decimal:2',
    ];

    public function room(): BelongsTo
    {
        return $this->belongsTo(ServiceRoom::class, 'room_id');
    }
}
