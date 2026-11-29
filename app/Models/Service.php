<?php

namespace App\Models;

use App\Models\Concerns\CleansUpUploads;
use App\Support\Media;
use App\Support\WhatsApp;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    use CleansUpUploads;

    /** Image columns stored on the "uploads" disk. */
    protected array $uploadColumns = ['image_path'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_published' => 'boolean', 'sort_order' => 'integer'];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true)->orderBy('sort_order');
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
