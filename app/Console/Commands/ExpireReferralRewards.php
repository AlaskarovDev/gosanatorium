<?php

namespace App\Console\Commands;

use App\Services\Referral\ReferralService;
use Illuminate\Console\Command;

/**
 * «Приведи друга», rule 2.9: bonuses past their expiry date get status «Истёк» (expired).
 *
 *   php artisan referral:expire-rewards
 */
class ExpireReferralRewards extends Command
{
    protected $signature = 'referral:expire-rewards';

    protected $description = 'Set status "expired" for referral bonuses past their expiry date';

    public function handle(ReferralService $service): int
    {
        $count = $service->expireRewards();
        $this->info("Expired bonuses: {$count}");

        return self::SUCCESS;
    }
}
