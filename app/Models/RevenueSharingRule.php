<?php

namespace App\Models;

use App\Models\Concerns\LogsAdminChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * How counseling revenue is split between a psychologist and GROWTHEDUH.
 * doctor_id / service_id null = "any". Percentages always total 100.
 * Precedence: doctor+service → doctor → service → global (RevenueShareService).
 */
class RevenueSharingRule extends Model
{
    use LogsAdminChanges;

    public function auditedFields(): array
    {
        return ['name', 'doctor_id', 'service_id', 'doctor_percentage', 'platform_percentage', 'is_active'];
    }

    protected $fillable = ['name', 'doctor_id', 'service_id', 'doctor_percentage', 'platform_percentage', 'is_active', 'notes'];

    protected function casts(): array
    {
        return ['doctor_percentage' => 'decimal:2', 'platform_percentage' => 'decimal:2', 'is_active' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saving(function (RevenueSharingRule $rule) {
            $sum = round((float) $rule->doctor_percentage + (float) $rule->platform_percentage, 2);
            if ($sum !== 100.0 || (float) $rule->doctor_percentage < 0 || (float) $rule->platform_percentage < 0) {
                throw new \InvalidArgumentException('Persentase psikolog dan platform harus berjumlah tepat 100%.');
            }
        });
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'doctor_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function scopeLabel(): string
    {
        return match (true) {
            $this->doctor_id && $this->service_id => 'Psikolog + layanan',
            (bool) $this->doctor_id => 'Per psikolog',
            (bool) $this->service_id => 'Per layanan',
            default => 'Global',
        };
    }
}
