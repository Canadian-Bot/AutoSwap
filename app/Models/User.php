<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

/** New accounts must confirm their email before selling, offering, paying, messaging or reporting (route `verified`). */
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /** Role constants. */
    public const ROLE_ADMIN = 'admin';
    public const ROLE_SUPER_ADMIN = 'super_admin';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'whatsapp',
        // verified_at, is_admin, and role are deliberately not mass assignable (set by admins/seeders only).
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'verified_at' => 'datetime',
            'suspended_at' => 'datetime',
            'is_admin' => 'boolean',
            'role' => 'string',
            'password' => 'hashed',
        ];
    }

    /** Verified seller/dealer (identity checked by AutoSwap), not email verification. */
    public function isVerifiedSeller(): bool
    {
        return $this->verified_at !== null;
    }

    public function scopeVerifiedSellers(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->whereNotNull('verified_at');
    }

    /** Suspended by an admin: can't log in; listings were taken down. suspended_at is never mass assignable. */
    public function isSuspended(): bool
    {
        return $this->suspended_at !== null;
    }

    /** Reports other users filed about this person. */
    public function reportsAgainst(): \Illuminate\Database\Eloquent\Relations\MorphMany
    {
        return $this->morphMany(Report::class, 'reportable');
    }

    /** Reports this user filed. */
    public function reportsMade(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Report::class, 'reporter_id');
    }

    public function payments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** Check if user has admin role (admin or super_admin). */
    public function isAdmin(): bool
    {
        return in_array($this->role, [self::ROLE_ADMIN, self::ROLE_SUPER_ADMIN], true) || (bool) $this->is_admin;
    }

    /** Check if user is a super admin. */
    public function isSuperAdmin(): bool
    {
        return $this->role === self::ROLE_SUPER_ADMIN;
    }

    /** Check if user can manage other admins. */
    public function canManageAdmins(): bool
    {
        return $this->isSuperAdmin();
    }

    /** True if the user's latest seller application has KYC verified. */
    public function isKycVerified(): bool
    {
        // If the kyc_verified attribute was added via scopeWithKycVerified, use it
        if (isset($this->attributes['kyc_verified'])) {
            return (bool) $this->attributes['kyc_verified'];
        }

        return $this->getLatestSellerApplication()?->isKycVerified() === true;
    }

    /** wa.me link with an optional prefilled message, or null when no WhatsApp number. */
    public function whatsappUrl(?string $message = null): ?string
    {
        return \App\Support\WhatsApp::link($this->whatsapp, $message);
    }

    /**
     * Car listings owned by this user (as seller).
     */
    public function cars(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Car::class);
    }

    /** Saved cars (favourites). */
    public function favorites(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Favorite::class);
    }

    /** "Super Admin", "Admin", "Verified seller" or "Member" (the dashboard user card). */
    public function roleLabel(): string
    {
        return match (true) {
            $this->isSuperAdmin() => "Super Admin",
            $this->isAdmin() => "Admin",
            $this->isVerifiedSeller() => "Verified seller",
            default => "Member",
        };
    }

    public function sellerApplications(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(SellerApplication::class);
    }

    /** Most recent seller application (any status), or null. */
    public function latestSellerApplication(): ?SellerApplication
    {
        return $this->sellerApplications()->latest('id')->first();
    }

    /** Alias for backward compatibility. */
    public function getLatestSellerApplication(): ?SellerApplication
    {
        return $this->latestSellerApplication();
    }

    /** Add KYC verified status as a subquery to the query. */
    public function scopeWithKycVerified(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->leftJoinSub(
            SellerApplication::query()
                ->select('user_id')
                ->selectRaw("MAX(CASE WHEN kyc_status = 'verified' THEN 1 ELSE 0 END) as kyc_verified")
                ->groupBy('user_id'),
            'kyc_sub',
            'kyc_sub.user_id',
            '=',
            'users.id'
        )->select('users.*')
          ->addSelect(\DB::raw('COALESCE(kyc_sub.kyc_verified, 0) as kyc_verified'));
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        return Str::of($this->name)
            ->explode(' ')
            ->map(fn (string $name) => Str::of($name)->substr(0, 1))
            ->implode('');
    }

    /** Ad campaigns created by this user. */
    public function adCampaigns(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(AdCampaign::class);
    }
}
