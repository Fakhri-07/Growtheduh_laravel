<?php

namespace App\Models;

use App\Models\Concerns\CleansUpUploads;
use App\Support\Media;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class Article extends Model
{
    use CleansUpUploads;

    /** Image columns stored on the "uploads" disk. */
    protected array $uploadColumns = ['featured_image_path'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_featured' => 'boolean', 'is_premium' => 'boolean', 'published_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        // Publishing without a date publishes now.
        static::saving(function (Article $article) {
            if ($article->status === 'published' && ! $article->published_at) {
                $article->published_at = now();
            }
        });
    }

    /** Visible to the public: published and the publish date has arrived. */
    public function scopeLive(Builder $query): Builder
    {
        return $query->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->orderByDesc('published_at');
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(ArticleCategory::class)->orderBy('sort_order');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(TeamMember::class, 'author_id');
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function imageUrl(): ?string
    {
        return Media::url($this->featured_image_path);
    }

    public function authorLabel(SiteSetting $settings): string
    {
        return $this->author?->full_name ?: ($this->author_name ?: 'Tim '.$settings->brand_name);
    }

    public function readingMinutes(): int
    {
        return max(1, (int) round(str_word_count(strip_tags($this->content ?? '')) / 200));
    }

    /**
     * Admin-authored Markdown rendered safely: raw HTML is stripped and
     * unsafe links (javascript:, etc.) are disallowed.
     */
    public function contentHtml(): string
    {
        return Str::markdown($this->content ?? '', [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);
    }

    public function metaDescription(): string
    {
        return $this->seo_description
            ?: ($this->excerpt ?: Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags($this->contentHtml()))), 160));
    }
}
