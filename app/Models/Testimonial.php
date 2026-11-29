<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Testimonial extends Model
{
    /**
     * Admins edit all fields via the panel. The public review form never
     * mass-assigns request input: ReviewController builds the record from a
     * strict whitelist and always forces status "pending" / unverified.
     */
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'claims_client' => 'boolean',
            'consent_publication' => 'boolean',
            'is_verified' => 'boolean',
            'approved_at' => 'datetime',
        ];
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', 'approved')->orderByDesc('created_at');
    }

    /** Average rating and distribution of approved reviews. */
    public static function stats(): array
    {
        $ratings = static::query()->where('status', 'approved')->pluck('rating');
        $distribution = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
        foreach ($ratings as $r) {
            if (isset($distribution[$r])) {
                $distribution[$r]++;
            }
        }
        $count = $ratings->count();

        return [
            'count' => $count,
            'average' => $count ? round($ratings->avg(), 1) : 0,
            'distribution' => $distribution,
        ];
    }
}
