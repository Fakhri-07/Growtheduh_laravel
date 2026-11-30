<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Revenue-sharing snapshot for one paid counseling transaction. An
 * accounting record only (simulated revenue in this phase) — no payout.
 * Later rule changes never touch existing rows.
 */
class DoctorEarning extends Model
{
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'rule_snapshot' => 'array',
            'gross_amount' => 'decimal:2',
            'doctor_percentage' => 'decimal:2',
            'platform_percentage' => 'decimal:2',
            'doctor_share' => 'decimal:2',
            'platform_share' => 'decimal:2',
            'is_simulated' => 'boolean',
            'calculated_at' => 'datetime',
        ];
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(CounselingBooking::class, 'counseling_booking_id');
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'doctor_id');
    }

    public function rule(): BelongsTo
    {
        return $this->belongsTo(RevenueSharingRule::class, 'revenue_sharing_rule_id');
    }
}
