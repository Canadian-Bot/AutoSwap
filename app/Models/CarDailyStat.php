<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One car's views and saves on one day. Written by App\Services\CarStats (upserts), read for the dashboard charts. */
class CarDailyStat extends Model
{
    public $timestamps = false;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['date' => 'date', 'views' => 'integer', 'saves' => 'integer'];
    }

    public function car(): BelongsTo
    {
        return $this->belongsTo(Car::class);
    }
}
