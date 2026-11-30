<?php

namespace App\Models;

use App\Models\Concerns\CleansUpUploads;
use App\Models\Concerns\LogsAdminChanges;
use App\Support\Media;
use App\Support\Money;
use App\Support\WhatsApp;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Service extends Model
{
    use CleansUpUploads;
    use LogsAdminChanges;

    public function auditedFields(): array
    {
        return ['is_bookable', 'price_per_session', 'session_duration_minutes', 'max_sessions'];
    }

    /** Image columns stored on the "uploads" disk. */
    protected array $uploadColumns = ['image_path'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean', 'sort_order' => 'integer',
            'is_bookable' => 'boolean', 'price_per_session' => 'decimal:2',
            'session_duration_minutes' => 'integer', 'max_sessions' => 'integer',
        ];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true)->orderBy('sort_order');
    }

    /** Services a patient can book and pay for online (simulated payment in this phase). */
    public function scopeBookable(Builder $query): Builder
    {
        return $query->where('is_published', true)->where('is_bookable', true)
            ->whereNotNull('price_per_session')->where('price_per_session', '>', 0)->orderBy('sort_order');
    }

    public function isBookable(): bool
    {
        return $this->is_published && $this->is_bookable && $this->price_per_session !== null && (float) $this->price_per_session > 0;
    }

    /** Psychologist accounts assigned to this service (none = every verified psychologist). */
    public function doctors(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'doctor_service', 'service_id', 'user_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(CounselingBooking::class);
    }

    public function sessionPriceLabel(): string
    {
        return Money::format($this->price_per_session).' / sesi';
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function itemList(): array
    {
        return Media::lines($this->items);
    }

    public function imageUrl(): ?string
    {
        return Media::url($this->image_path);
    }

    public function whatsappUrl(SiteSetting $settings): ?string
    {
        return $settings->whatsappUrl($this->whatsapp_message ?: WhatsApp::serviceMessage($this->title));
    }

    /** Optional practical info confirmed by GROWTHEDUH (label => value). */
    public function facts(): array
    {
        return array_filter([
            'Biaya' => $this->price_info,
            'Durasi' => $this->duration_info,
            'Lokasi' => $this->location_info,
        ]);
    }
}
