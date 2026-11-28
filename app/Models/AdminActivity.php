<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** One admin action in the audit trail. Written by App\Support\AdminLog; never edited. */
class AdminActivity extends Model
{
    public const UPDATED_AT = null;

    /** Groups shown as filters on /admin/activity (prefix of `action`). */
    public const GROUPS = [
        'listing' => 'Listings', 'seller' => 'Sellers', 'user' => 'Users', 'report' => 'Reports',
        'ad' => 'Ad campaigns', 'payment' => 'Payments', 'featured' => 'Featured', 'content' => 'Content',
        'settings' => 'Settings', 'admin' => 'Admins',
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['meta' => 'array', 'created_at' => 'datetime'];
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function groupLabel(): string
    {
        return self::GROUPS[strstr($this->action, '.', true) ?: $this->action] ?? 'Other';
    }
}
