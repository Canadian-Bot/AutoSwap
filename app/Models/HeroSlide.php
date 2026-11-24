<?php

namespace App\Models;

use App\Enums\HeroPage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

class HeroSlide extends Model
{
    /** @use HasFactory<\Database\Factories\HeroSlideFactory> */
    use HasFactory;

    public const MAX_OVERLAY = 80;

    protected $fillable = [
        'page', 'image_path', 'heading', 'subheading', 'button_label', 'button_url',
        'overlay', 'position', 'is_active', 'credit_name', 'credit_url', 'source_url',
    ];

    protected function casts(): array
    {
        return [
            'page' => HeroPage::class,
            'overlay' => 'integer',
            'position' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Remove the image file when a slide is deleted.
        static::deleted(function (HeroSlide $slide) {
            if ($slide->image_path) {
                Storage::disk('public')->delete($slide->image_path);
            }
        });
    }

    public function scopeForPage(Builder $query, HeroPage|string $page): Builder
    {
        return $query->where('page', $page instanceof HeroPage ? $page->value : $page);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('position')->orderBy('id');
    }

    /** Active slides for a page, in display order. */
    public static function showing(HeroPage|string $page): Collection
    {
        return static::query()->forPage($page)->active()->ordered()->get();
    }

    /** Public URL built from the current request host (same approach as CarImage). */
    public function url(): string
    {
        return asset('storage/'.ltrim($this->image_path, '/'));
    }

    public function hasCredit(): bool
    {
        return filled($this->credit_name);
    }

    public function hasText(): bool
    {
        return filled($this->heading) || filled($this->subheading);
    }

    public function hasButton(): bool
    {
        return filled($this->button_label) && filled($this->button_url);
    }

    /** Accessible label for the slide. */
    public function label(): string
    {
        return $this->heading ?: ($this->subheading ?: 'Featured image');
    }
}
