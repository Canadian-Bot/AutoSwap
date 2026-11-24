<?php

namespace App\Models;

use App\Support\DemoPhotos;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Post extends Model
{
    use HasFactory;

    protected $fillable = [
        'title', 'slug', 'excerpt', 'body', 'cover', 'cover_credit_name', 'cover_credit_url', 'cover_source_url', 'published_at',
    ];

    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::saving(function (Post $post) {
            if (blank($post->slug)) {
                $post->slug = Str::slug($post->title);
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    /** Markdown body rendered to HTML with raw HTML stripped. */
    public function bodyHtml(): string
    {
        return Str::markdown($this->body, ['html_input' => 'strip', 'allow_unsafe_links' => false]);
    }

    public function readingMinutes(): int
    {
        return max(1, (int) ceil(str_word_count(strip_tags($this->body)) / 200));
    }

    public function coverUrl(): ?string
    {
        return $this->cover ? asset('storage/'.ltrim($this->cover, '/')) : null;
    }

    /** Smaller cover (demo photos ship a 400px-wide copy in thumbs/), or null. */
    public function coverThumbUrl(): ?string
    {
        return $this->cover && str_starts_with($this->cover, DemoPhotos::DIR.'/')
            ? asset('storage/'.DemoPhotos::thumbPath($this->cover))
            : null;
    }

    /** Alt text for the cover (from the demo photo manifest when available). */
    public function coverAlt(): string
    {
        return (string) (DemoPhotos::find($this->cover)['alt'] ?? '');
    }

    public function hasCoverCredit(): bool
    {
        return filled($this->cover_credit_name);
    }
}
