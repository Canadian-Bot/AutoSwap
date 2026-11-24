<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A user's request to become a verified seller. Admins approve or reject it on /admin/sellers.
 * status, admin_note, reviewed_by and reviewed_at are set by admins only (not mass assignable).
 */
class SellerApplication extends Model
{
    public const PENDING = 'pending';
    public const APPROVED = 'approved';
    public const REJECTED = 'rejected';

    public const TYPES = ['individual' => 'Individual', 'dealer' => 'Dealer / business'];

    protected $fillable = ['phone', 'whatsapp', 'seller_type', 'business_name', 'state', 'city', 'about'];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::PENDING);
    }

    public function isPending(): bool
    {
        return $this->status === self::PENDING;
    }

    public function isRejected(): bool
    {
        return $this->status === self::REJECTED;
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->seller_type] ?? ucfirst((string) $this->seller_type);
    }
}
