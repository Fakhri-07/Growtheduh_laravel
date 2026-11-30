<?php

namespace App\Models;

use App\Models\Concerns\CleansUpUploads;
use App\Models\Concerns\LogsAdminChanges;
use App\Support\Media;
use App\Support\WhatsApp;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/** Single-row table (id = 1) holding brand, contact and page content. */
class SiteSetting extends Model
{
    use LogsAdminChanges;

    /** Contact + financial settings are audited (Admin → Log keuangan). */
    public function auditedFields(): array
    {
        return ['whatsapp_number', 'consultation_contact_method', 'default_session_price', 'default_membership_price',
            'default_membership_tax_rate', 'default_membership_duration_days', 'booking_payment_window_minutes'];
    }

    use CleansUpUploads;

    /** Image columns stored on the "uploads" disk. */
    protected array $uploadColumns = ['logo_path'];

    protected $guarded = ['id'];

    private const CACHE_KEY = 'site_settings';

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
    }

    /**
     * Cached settings row, created on first access if missing. Plain
     * attributes are cached (Laravel refuses to unserialize objects from the
     * cache), then hydrated back into a model. Memoised per request.
     */
    public static function current(): self
    {
        static $memo = null;
        if ($memo !== null && ! app()->runningUnitTests()) {
            return $memo;
        }

        $attributes = Cache::rememberForever(
            self::CACHE_KEY,
            fn () => static::query()->firstOrCreate(['id' => 1])->getAttributes(),
        );

        return $memo = (new static)->newFromBuilder($attributes);
    }

    public function logoUrl(): string
    {
        return Media::url($this->logo_path) ?? asset('images/logo-growtheduh.png');
    }

    public function whatsappUrl(?string $message = null): ?string
    {
        return WhatsApp::url($this->whatsapp_number, $message ?? $this->whatsapp_message);
    }

    public function whatsappDisplay(): ?string
    {
        $n = WhatsApp::normalize($this->whatsapp_number);

        return $n ? '+'.$n : null;
    }

    /** Social links that are filled in, with display handles. */
    public function socials(): array
    {
        $items = [];
        foreach (['instagram' => 'Instagram', 'tiktok' => 'TikTok', 'linkedin' => 'LinkedIn'] as $key => $label) {
            $url = $this->{$key.'_url'};
            if ($url) {
                $segment = trim((string) parse_url($url, PHP_URL_PATH), '/');
                $segment = $segment === '' ? $url : basename($segment);
                $items[] = [
                    'key' => $key,
                    'label' => $label,
                    'url' => $url,
                    'handle' => str_starts_with($segment, '@') ? $segment : '@'.$segment,
                ];
            }
        }

        return $items;
    }

    public function missionItems(): array
    {
        return Media::lines($this->mission);
    }

    public function valueItems(): array
    {
        return Media::lines($this->values_text);
    }
}
