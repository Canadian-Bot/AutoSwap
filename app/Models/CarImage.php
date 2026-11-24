<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class CarImage extends Model
{
    /** @use HasFactory<\Database\Factories\CarImageFactory> */
    use HasFactory;

    protected $fillable = ['car_id', 'path', 'thumb_path', 'alt', 'position', 'credit_name', 'credit_url', 'source_url'];

    protected function casts(): array
    {
        return ['position' => 'integer'];
    }

    /**
     * Seller uploads live under listings/{car_id}/. Only those files are deleted with a row: the demo
     * photos under photos/ (and seeded covers under cars/) are shared seed assets.
     */
    public const UPLOAD_DIR = 'listings/';

    protected static function booted(): void
    {
        // Remove the photo and its thumbnail from the public disk with the row (uploads only).
        static::deleting(function (CarImage $image) {
            $files = collect([$image->path, $image->thumb_path])
                ->filter(fn ($p) => filled($p) && str_starts_with($p, self::UPLOAD_DIR) && ! str_contains($p, '..'))
                ->values()->all();

            if ($files !== []) {
                Storage::disk('public')->delete($files);
            }
        });
    }

    public function car(): BelongsTo
    {
        return $this->belongsTo(Car::class);
    }

    /** Public URL built from the current request host (APP_URL may not match the dev server). */
    public function url(): string
    {
        return asset('storage/'.ltrim($this->path, '/'));
    }

    /** Small version for cards and thumbnail strips; falls back to the full image. */
    public function getThumbUrlAttribute(): string
    {
        return $this->thumb_path ? asset('storage/'.ltrim($this->thumb_path, '/')) : $this->url();
    }

    public function hasCredit(): bool
    {
        return filled($this->credit_name);
    }
}
