<?php

declare(strict_types=1);

namespace App\Models\Referral;

use Illuminate\Database\Eloquent\Model;

/** Audit log of admin actions in the referral program (who, when, what). */
class ReferralLog extends Model
{
    protected $table = 'referral_logs';

    protected $fillable = ['admin_id', 'admin_name', 'action', 'subject_type', 'subject_id', 'details'];

    public static function record(string $action, ?string $subjectType = null, ?int $subjectId = null, string $details = ''): void
    {
        try {
            $admin = auth('admin')->user();
            self::create([
                'admin_id' => $admin?->id,
                'admin_name' => $admin ? ($admin->name ?? $admin->email ?? null) : 'system',
                'action' => $action,
                'subject_type' => $subjectType,
                'subject_id' => $subjectId,
                'details' => mb_substr($details, 0, 2000),
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Referral log failed: ' . $e->getMessage());
        }
    }
}
