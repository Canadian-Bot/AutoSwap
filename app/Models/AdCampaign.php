<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdCampaign extends Model
{
    public const PLACEMENT_HOME_HERO = 'home_hero';
    public const PLACEMENT_HOME_SIDEBAR = 'home_sidebar';
    public const PLACEMENT_BROWSE_TOP = 'browse_top';
    public const PLACEMENT_BROWSE_SIDEBAR = 'browse_sidebar';
    public const PLACEMENT_SEARCH_RESULTS = 'search_results';
    public const PLACEMENT_CAR_DETAIL = 'car_detail';

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PENDING = 'pending';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_PAUSED = 'paused';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'user_id',
        'title',
        'description',
        'target_url',
        'placement',
        'status',
        'budget',
        'daily_budget',
        'spent',
        'impressions',
        'clicks',
        'starts_at',
        'ends_at',
        'targeting',
        'image_path',
        'paystack_reference',
        'paid_at',
        'approved_by',
        'approved_at',
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'budget' => 'decimal:2',
            'daily_budget' => 'decimal:2',
            'spent' => 'decimal:2',
            'targeting' => 'array',
            'starts_at' => 'date',
            'ends_at' => 'date',
            'paid_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    public function scopeCurrentlyRunning(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE)
            ->where(function ($q) {
                $q->whereNull('starts_at')
                    ->orWhere('starts_at', '<=', now());
            })
            ->where(function ($q) {
                // ends_at is a date: the campaign runs through its whole last day.
                $q->whereNull('ends_at')
                    ->orWhere('ends_at', '>=', now()->startOfDay());
            })
            ->where(function ($q) {
                $q->where('budget', 0)
                    ->orWhereColumn('spent', '<', 'budget'); // column vs column (was comparing to the string 'budget')
            })
            ->where(function ($q) {
                // Daily pacing: total spend stays under daily_budget × days run so far (start day counts as 1).
                // "Today" comes from the app (app timezone) so the DB server's clock/timezone can't shift it.
                // Works on SQLite (dev/tests) and MySQL.
                $today = now()->toDateString();
                $daysRun = $q->getConnection()->getDriverName() === 'sqlite'
                    ? '(julianday(?) - julianday(date(COALESCE(starts_at, ?))) + 1)'
                    : '(DATEDIFF(?, DATE(COALESCE(starts_at, ?))) + 1)';

                $q->where('daily_budget', 0)->orWhereRaw("spent < daily_budget * {$daysRun}", [$today, $today]);
            });
    }

    public function scopeByPlacement(Builder $query, string $placement): Builder
    {
        return $query->where('placement', $placement);
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function isRunning(): bool
    {
        if ($this->status !== self::STATUS_ACTIVE) {
            return false;
        }

        if ($this->starts_at && $this->starts_at > now()) {
            return false;
        }

        if ($this->ends_at && $this->ends_at < now()) {
            return false;
        }

        if ($this->budget > 0 && $this->spent >= $this->budget) {
            return false;
        }

        return true;
    }

    public function placementLabel(): string
    {
        return match ($this->placement) {
            self::PLACEMENT_HOME_HERO => 'Home Hero Banner',
            self::PLACEMENT_HOME_SIDEBAR => 'Home Sidebar',
            self::PLACEMENT_BROWSE_TOP => 'Browse Top Banner',
            self::PLACEMENT_BROWSE_SIDEBAR => 'Browse Sidebar',
            self::PLACEMENT_SEARCH_RESULTS => 'Search Results',
            self::PLACEMENT_CAR_DETAIL => 'Car Detail Page',
            default => ucfirst(str_replace('_', ' ', $this->placement)),
        };
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_DRAFT => 'Draft',
            self::STATUS_PENDING => 'Pending Review',
            self::STATUS_ACTIVE => 'Active',
            self::STATUS_PAUSED => 'Paused',
            self::STATUS_COMPLETED => 'Completed',
            self::STATUS_REJECTED => 'Rejected',
            default => ucfirst($this->status),
        };
    }

    public function statusColor(): string
    {
        return match ($this->status) {
            self::STATUS_DRAFT => 'zinc',
            self::STATUS_PENDING => 'amber',
            self::STATUS_ACTIVE => 'emerald',
            self::STATUS_PAUSED => 'sky',
            self::STATUS_COMPLETED => 'blue',
            self::STATUS_REJECTED => 'red',
            default => 'zinc',
        };
    }

    public function getImageUrl(): ?string
    {
        return $this->image_path ? asset('storage/' . $this->image_path) : null;
    }

    public function ctr(): float
    {
        if ($this->impressions === 0) {
            return 0.0;
        }

        return round(($this->clicks / $this->impressions) * 100, 2);
    }

    public function remainingBudget(): float
    {
        return max(0, $this->budget - $this->spent);
    }

    public function recordImpression(): void
    {
        $this->increment('impressions');
    }

    public function recordClick(): void
    {
        $this->increment('clicks');
    }

    public function recordSpend(float $amount): void
    {
        $this->increment('spent', $amount);
    }

    /** Validate that required fields are set before payment. */
    public function validateRequiredFields(): void
    {
        $errors = [];

        if (empty($this->title)) {
            $errors['title'] = 'Campaign title is required.';
        }

        if (empty($this->placement)) {
            $errors['placement'] = 'Ad placement is required.';
        }

        if (empty($this->starts_at)) {
            $errors['starts_at'] = 'Start date is required.';
        }

        if (empty($this->ends_at)) {
            $errors['ends_at'] = 'End date is required.';
        }

        if ($this->budget <= 0) {
            $errors['budget'] = 'Budget must be greater than zero.';
        }

        if (! empty($this->daily_budget) && $this->daily_budget > $this->budget) {
            $errors['daily_budget'] = 'Daily budget cannot exceed total budget.';
        }

        if (! empty($errors)) {
            throw \Illuminate\Validation\ValidationException::withMessages($errors);
        }
    }
}