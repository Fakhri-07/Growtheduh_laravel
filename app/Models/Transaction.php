<?php

namespace App\Models;

use App\Enums\Payments\TransactionStatus;
use App\Enums\Payments\TransactionType;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

/**
 * A purchase by a patient (Premium membership or counseling). Amounts are
 * calculated on the server and frozen here. In this phase every row is a
 * SIMULATION (is_simulated, gateway "simulated"): no money is moved.
 * Nothing is mass assignable — PaymentService writes every field.
 */
class Transaction extends Model
{
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'type' => TransactionType::class,
            'status' => TransactionStatus::class,
            'item_snapshot' => 'array',
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'tax_included' => 'boolean',
            'tax_rate' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total' => 'decimal:2',
            'is_simulated' => 'boolean',
            'paid_at' => 'datetime',
            'failed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'refunded_at' => 'datetime',
        ];
    }

    public static function newReference(): string
    {
        return 'TRX-'.now()->format('ymd').'-'.Str::upper(Str::random(6));
    }

    public function getRouteKeyName(): string
    {
        return 'reference';
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(MembershipPlan::class, 'membership_plan_id');
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(CounselingBooking::class, 'counseling_booking_id');
    }

    public function earning(): HasOne
    {
        return $this->hasOne(DoctorEarning::class);
    }

    public function isPending(): bool
    {
        return $this->status === TransactionStatus::Pending;
    }

    public function isPaid(): bool
    {
        return $this->status === TransactionStatus::Paid;
    }

    public function paymentMethodLabel(): string
    {
        return $this->is_simulated ? 'Simulasi pembayaran (development)' : $this->payment_method;
    }

    public function money(string $field): string
    {
        return Money::format($this->{$field});
    }
}
