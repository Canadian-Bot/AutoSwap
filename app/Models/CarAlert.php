<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A saved "notify me" request.
 */
class CarAlert extends Model
{
    protected $fillable = [
        'user_id',
        'email',
        'make',
        'model',
        'min_price',
        'max_price',
        'year_from',
        'year_to',
        'state',
        'active',
        'last_notified_at',
    ];

    protected function casts(): array
    {
        return [
            'min_price' => 'integer',
            'max_price' => 'integer',
            'year_from' => 'integer',
            'year_to' => 'integer',
            'active' => 'boolean',
            'last_notified_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Check if a car matches this alert's criteria.
     */
    public function matches(Car $car): bool
    {
        if (!$this->active) {
            return false;
        }

        // Make
        if ($this->make && stripos($car->make, $this->make) === false) {
            return false;
        }

        // Model
        if ($this->model && stripos($car->model, $this->model) === false) {
            return false;
        }

        // State
        if ($this->state && stripos($car->state, $this->state) === false) {
            return false;
        }

        // Price range
        if ($this->min_price && $car->price < $this->min_price) {
            return false;
        }
        if ($this->max_price && $car->price > $this->max_price) {
            return false;
        }

        // Year range
        if ($this->year_from && $car->year < $this->year_from) {
            return false;
        }
        if ($this->year_to && $car->year > $this->year_to) {
            return false;
        }

        return true;
    }
}
