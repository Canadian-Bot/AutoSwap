<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Offer extends Model
{
    use HasFactory;

    public const TYPES = ['purchase', 'swap'];
    public const STATUSES = ['pending', 'accepted', 'rejected', 'countered', 'withdrawn'];
    public const TOUP_DIRECTIONS = ['buyer_pays', 'seller_pays'];

    protected $fillable = [
        'car_id',
        'buyer_id',
        'offered_car_id',
        'type',
        'amount',
        'topup_direction',
        'message',
        'status',
        'counter_message',
        'counter_amount',
        'responded_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'counter_amount' => 'integer',
            'responded_at' => 'datetime',
        ];
    }

    public function car(): BelongsTo
    {
        return $this->belongsTo(Car::class);
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function offeredCar(): BelongsTo
    {
        return $this->belongsTo(Car::class, 'offered_car_id');
    }

    /**
     * The seller (owner of the car). A real relation (through cars) so it can be eager-loaded, which queued
     * notifications need when they restore an offer; `$this->car->seller()` broke when car wasn't loaded.
     */
    public function seller(): \Illuminate\Database\Eloquent\Relations\HasOneThrough
    {
        return $this->hasOneThrough(User::class, Car::class, 'id', 'id', 'car_id', 'user_id');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', 'pending');
    }

    public function scopeForCar(Builder $query, int $carId): Builder
    {
        return $query->where('car_id', $carId);
    }

    public function scopeForBuyer(Builder $query, int $buyerId): Builder
    {
        return $query->where('buyer_id', $buyerId);
    }

    public function isPurchase(): bool
    {
        return $this->type === 'purchase';
    }

    public function isSwap(): bool
    {
        return $this->type === 'swap';
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isAccepted(): bool
    {
        return $this->status === 'accepted';
    }

    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }

    public function isCountered(): bool
    {
        return $this->status === 'countered';
    }

    public function isWithdrawn(): bool
    {
        return $this->status === 'withdrawn';
    }

    public function canBeRespondedTo(): bool
    {
        return $this->isPending();
    }

    public function canBeWithdrawn(): bool
    {
        return $this->isPending();
    }

    public function getTopupDirectionLabel(): string
    {
        return match ($this->topup_direction) {
            'buyer_pays' => 'Buyer pays top-up',
            'seller_pays' => 'Seller pays top-up',
            default => '',
        };
    }

    public function getTypeLabel(): string
    {
        return $this->type === 'purchase' ? 'Purchase offer' : 'Swap proposal';
    }
}