<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Append-only audit trail of financial/booking administration. */
class FinancialActivityLog extends Model
{
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['previous_values' => 'array', 'new_values' => 'array'];
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public static function record(string $action, string $description, ?Model $subject = null, ?array $previous = null, ?array $new = null, ?User $admin = null): void
    {
        $log = new self;
        $log->forceFill([
            'admin_id' => ($admin ?? auth()->user())?->id,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'action' => $action,
            'description' => mb_substr($description, 0, 500),
            'previous_values' => $previous,
            'new_values' => $new,
        ])->save();
    }
}
