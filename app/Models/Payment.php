<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use HasFactory;

    public const TYPES = ['deposit', 'full', 'featured'];
    public const STATUSES = ['initialized', 'pending', 'success', 'failed', 'abandoned'];

    protected $fillable = [
        'user_id',
        'car_id',
        'offer_id',
        'type',
        'amount',
        'paystack_reference',
        'paystack_access_code',
        'status',
        'paystack_response',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'paystack_response' => 'array',
            'paid_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function car(): BelongsTo
    {
        return $this->belongsTo(Car::class);
    }

    public function offer(): BelongsTo
    {
        return $this->belongsTo(Offer::class);
    }

    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    public function scopeForCar(Builder $query, int $carId): Builder
    {
        return $query->where('car_id', $carId);
    }

    public function scopeSuccessful(Builder $query): Builder
    {
        return $query->where('status', 'success');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->whereIn('status', ['initialized', 'pending']);
    }

    public function isDeposit(): bool
    {
        return $this->type === 'deposit';
    }

    public function isFull(): bool
    {
        return $this->type === 'full';
    }

    public function isSuccessful(): bool
    {
        return $this->status === 'success';
    }

    public function getTypeLabel(): string
    {
        return $this->type === 'deposit' ? 'Deposit' : 'Full payment';
    }

    public function getStatusLabel(): string
    {
        return match ($this->status) {
            'initialized' => 'Initialized',
            'pending' => 'Pending',
            'success' => 'Completed',
            'failed' => 'Failed',
            'abandoned' => 'Abandoned',
            default => ucfirst($this->status),
        };
    }
}