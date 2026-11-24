<?php

namespace App\Models;

use App\Enums\CarCondition;
use App\Enums\CarStatus;
use App\Enums\Transmission;
use App\Support\Naira;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Car extends Model
{
    /** @use HasFactory<\Database\Factories\CarFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id', 'slug', 'title', 'make', 'model', 'year', 'price', 'previous_price', 'mileage_km',
        'condition', 'transmission', 'fuel_type', 'body_type', 'color', 'state', 'city',
        'vin', 'description', 'open_to_swap', 'swap_preferences', 'featured', 'status', 'views',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'price' => 'integer',
            'previous_price' => 'integer',
            'mileage_km' => 'integer',
            'views' => 'integer',
            'open_to_swap' => 'boolean',
            'featured' => 'boolean',
            'condition' => CarCondition::class,
            'transmission' => Transmission::class,
            'status' => CarStatus::class,
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Remove the seller's uploaded photos with the car. The car_images rows go by DB cascade (no model
        // events), so the whole listings/{id} folder is removed here. Demo photos live elsewhere and stay.
        static::deleting(function (Car $car) {
            if ($car->id) {
                Storage::disk('public')->deleteDirectory(CarImage::UPLOAD_DIR.(int) $car->id);
            }
        });

        static::saving(function (Car $car) {
            if (blank($car->title)) {
                $car->title = trim("{$car->year} {$car->make} {$car->model}");
            }

            if (blank($car->slug)) {
                $car->slug = static::uniqueSlug($car->title);
            }
        });
    }

    public static function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'car';

        do {
            $slug = $base.'-'.Str::lower(Str::random(6));
        } while (static::where('slug', $slug)->exists());

        return $slug;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** Admin who approved the listing. */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function images(): HasMany
    {
        return $this->hasMany(CarImage::class)->orderBy('position');
    }

    public function coverImage(): HasOne
    {
        return $this->hasOne(CarImage::class)->ofMany(['position' => 'min', 'id' => 'min']);
    }

    /** People who saved this car. */
    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class);
    }

    /** Daily views and saves (car_daily_stats). */
    public function dailyStats(): HasMany
    {
        return $this->hasMany(CarDailyStat::class);
    }

    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query->whereIn('status', CarStatus::publiclyVisible());
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('featured', true);
    }

    /** The first image, using whichever relation is already loaded. */
    public function cover(): ?CarImage
    {
        return $this->relationLoaded('coverImage')
            ? $this->coverImage
            : ($this->relationLoaded('images') ? $this->images->first() : $this->coverImage);
    }

    public function coverUrl(): ?string
    {
        return $this->cover()?->url();
    }

    /** Small cover for cards and lists (falls back to the full image when there is no thumbnail). */
    public function coverThumbUrl(): ?string
    {
        return $this->cover()?->thumb_url;
    }

    public function formattedPrice(): string
    {
        return Naira::format($this->price);
    }

    public function scopePriceDropped(Builder $query): Builder
    {
        return $query->whereNotNull('previous_price')->whereColumn('previous_price', '>', 'price');
    }

    public function hasPriceDrop(): bool
    {
        return $this->previous_price !== null && $this->previous_price > $this->price;
    }

    /** Whole-number percentage drop from previous_price, or null. */
    public function priceDropPercent(): ?int
    {
        if (! $this->hasPriceDrop()) {
            return null;
        }

        return (int) round(($this->previous_price - $this->price) / $this->previous_price * 100);
    }

    public function isReserved(): bool
    {
        return $this->status === CarStatus::Reserved;
    }

    /** Pending, rejected or draft: only the owner and admins may see it. */
    public function isHidden(): bool
    {
        return $this->status->isHidden();
    }

    public function isSold(): bool
    {
        return $this->status === CarStatus::Sold;
    }

    /** VIN with the middle characters hidden, e.g. "1HG•••••••••4567". */
    public function maskedVin(): ?string
    {
        $vin = trim((string) $this->vin);

        if ($vin === '') {
            return null;
        }

        if (strlen($vin) <= 7) {
            return str_repeat('•', strlen($vin));
        }

        return substr($vin, 0, 3).str_repeat('•', strlen($vin) - 7).substr($vin, -4);
    }
}
