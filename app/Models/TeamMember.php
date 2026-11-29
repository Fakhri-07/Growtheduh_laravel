<?php

namespace App\Models;

use App\Models\Concerns\CleansUpUploads;
use App\Support\Media;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TeamMember extends Model
{
    use CleansUpUploads;

    /** Image columns stored on the "uploads" disk. */
    protected array $uploadColumns = ['portrait_path'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_featured' => 'boolean', 'is_published' => 'boolean', 'sort_order' => 'integer'];
    }

    protected static function booted(): void
    {
        // Only one featured (main) profile at a time.
        static::saving(function (TeamMember $member) {
            if ($member->is_featured) {
                static::query()->where('is_featured', true)->whereKeyNot($member->getKey() ?? 0)->update(['is_featured' => false]);
            }
        });
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true)->orderByDesc('is_featured')->orderBy('sort_order');
    }

    public function articles(): HasMany
    {
        return $this->hasMany(Article::class, 'author_id');
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function portraitUrl(): ?string
    {
        return Media::url($this->portrait_path);
    }

    /** Sections shown on the profile page (heading => items). */
    public function profileSections(): array
    {
        return array_filter([
            'Pendidikan' => Media::lines($this->education),
            'Bidang Keahlian' => Media::lines($this->specializations),
            'Pengalaman Profesional' => Media::lines($this->experience),
            'Sertifikasi dan Legalitas' => Media::lines($this->qualifications),
        ]);
    }
}
