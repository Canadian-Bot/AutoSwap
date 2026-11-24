<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A user's saved car. price_at_save (kobo) lets "Saved cars" flag price drops since saving. */
class Favorite extends Model
{
    // user_id, car_id and price_at_save are always set explicitly by FavoriteService.
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['price_at_save' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function car(): BelongsTo
    {
        return $this->belongsTo(Car::class);
    }

    /** Whole-number % the price has fallen since it was saved, or null. */
    public function dropSinceSaved(): ?int
    {
        $car = $this->car;

        if (! $car || $this->price_at_save <= 0 || $car->price >= $this->price_at_save) {
            return null;
        }

        return max(1, (int) round(($this->price_at_save - $car->price) / $this->price_at_save * 100));
    }
}
