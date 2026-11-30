<?php

namespace App\Models;

use App\Enums\Counseling\BookingStatus;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

/**
 * A counseling booking: patient + psychologist + service + time slot, with
 * the price frozen at booking time. Becomes "confirmed" only after its
 * transaction is paid (simulated in this phase). Not mass assignable.
 */
class CounselingBooking extends Model
{
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'status' => BookingStatus::class,
            'pricing_snapshot' => 'array',
            'unit_price' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'total' => 'decimal:2',
            'sessions' => 'integer',
            'scheduled_at' => 'datetime',
            'payment_due_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public static function newReference(): string
    {
        return 'BK-'.now()->format('ymd').'-'.Str::upper(Str::random(5));
    }

    public function getRouteKeyName(): string
    {
        return 'reference';
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'doctor_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function transaction(): HasOne
    {
        return $this->hasOne(Transaction::class)->latestOfMany();
    }

    public function isConfirmed(): bool
    {
        return $this->status === BookingStatus::Confirmed;
    }

    /** Contact / meeting details are only for paid, active bookings. */
    public function canAccessConsultation(): bool
    {
        return in_array($this->status, [BookingStatus::Confirmed, BookingStatus::Completed], true);
    }

    public function serviceName(): string
    {
        return $this->pricing_snapshot['service']['title'] ?? $this->service?->title ?? '—';
    }

    public function doctorName(): string
    {
        return $this->pricing_snapshot['doctor']['name'] ?? $this->doctor?->name ?? '—';
    }

    public function scheduleLabel(): string
    {
        return $this->scheduled_at
            ? $this->scheduled_at->translatedFormat('l, j F Y').' pukul '.$this->scheduled_at->format('H:i').' WIB'
            : 'Jadwal dikoordinasikan via WhatsApp';
    }

    public function meetingLabel(): string
    {
        return ['zoom' => 'Zoom', 'google_meet' => 'Google Meet'][$this->meeting_platform] ?? 'tautan konsultasi';
    }

    public function money(string $field): string
    {
        return Money::format($this->{$field});
    }
}
