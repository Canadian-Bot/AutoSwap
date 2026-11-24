<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable // implements MustVerifyEmail
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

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
        // verified_at and is_admin are deliberately not mass assignable (set by admins/seeders only).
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
            'is_admin' => 'boolean',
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

    /** "Admin", "Verified seller" or "Member" (the dashboard user card). */
    public function roleLabel(): string
    {
        return match (true) {
            (bool) $this->is_admin => "Admin",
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
}
