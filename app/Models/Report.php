<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * A user's report about a listing (Car) or a person (User).
 * status, resolved_by, resolved_at and admin_note are set by admins only (not mass assignable).
 */
class Report extends Model
{
    public const OPEN = 'open';
    public const RESOLVED = 'resolved';
    public const DISMISSED = 'dismissed';

    public const REASONS = [
        'scam' => 'Scam or fraud',
        'wrong_info' => 'Wrong or misleading details',
        'sold' => 'Car is already sold',
        'duplicate' => 'Duplicate listing',
        'offensive' => 'Offensive or inappropriate',
        'other' => 'Something else',
    ];

    protected $fillable = ['reason', 'details'];

    protected function casts(): array
    {
        return ['resolved_at' => 'datetime'];
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function reportable(): MorphTo
    {
        return $this->morphTo();
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', self::OPEN);
    }

    public function reasonLabel(): string
    {
        return self::REASONS[$this->reason] ?? ucfirst(str_replace('_', ' ', $this->reason));
    }

    /** The user responsible for the reported thing: the seller of a car, or the reported user. */
    public function owner(): ?User
    {
        return match (true) {
            $this->reportable instanceof Car => $this->reportable->seller,
            $this->reportable instanceof User => $this->reportable,
            default => null,
        };
    }
}
