<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A user's request to become a verified seller. Admins approve or reject it on /admin/sellers.
 * status, admin_note, reviewed_by and reviewed_at are set by admins only (not mass assignable).
 * KYC fields: id_card_path, selfie_path, proof_of_address_path, kyc_status, kyc_admin_note, kyc_reviewed_by, kyc_reviewed_at
 */
class SellerApplication extends Model
{
    public const PENDING = 'pending';
    public const APPROVED = 'approved';
    public const REJECTED = 'rejected';

    public const KYC_PENDING = 'pending';
    public const KYC_VERIFIED = 'verified';
    public const KYC_REJECTED = 'rejected';
    public const KYC_RESUBMIT = 'resubmit';

    public const TYPES = ['individual' => 'Individual', 'dealer' => 'Dealer / business'];

    protected $fillable = [
        'phone',
        'whatsapp',
        'seller_type',
        'business_name',
        'state',
        'city',
        'about',
        'id_card_path',
        'selfie_path',
        'proof_of_address_path',
    ];

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
            'kyc_reviewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function kycReviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'kyc_reviewed_by');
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

    public function isKycPending(): bool
    {
        return $this->kyc_status === self::KYC_PENDING;
    }

    public function isKycVerified(): bool
    {
        return $this->kyc_status === self::KYC_VERIFIED;
    }

    public function isKycRejected(): bool
    {
        return $this->kyc_status === self::KYC_REJECTED;
    }

    public function isKycResubmit(): bool
    {
        return $this->kyc_status === self::KYC_RESUBMIT;
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->seller_type] ?? ucfirst((string) $this->seller_type);
    }

    public function kycStatusLabel(): string
    {
        return match ($this->kyc_status) {
            self::KYC_VERIFIED => 'Verified',
            self::KYC_REJECTED => 'Rejected',
            self::KYC_RESUBMIT => 'Resubmit Required',
            default => 'Pending',
        };
    }

    public function kycStatusColor(): string
    {
        return match ($this->kyc_status) {
            self::KYC_VERIFIED => 'green',
            self::KYC_REJECTED => 'red',
            self::KYC_RESUBMIT => 'amber',
            default => 'sky',
        };
    }

    public function hasKycDocuments(): bool
    {
        return $this->id_card_path || $this->selfie_path || $this->proof_of_address_path;
    }

    public function getKycDocumentUrls(): array
    {
        $urls = [];
        if ($this->id_card_path) {
            $urls['id_card'] = asset('storage/' . $this->id_card_path);
        }
        if ($this->selfie_path) {
            $urls['selfie'] = asset('storage/' . $this->selfie_path);
        }
        if ($this->proof_of_address_path) {
            $urls['proof_of_address'] = asset('storage/' . $this->proof_of_address_path);
        }
        return $urls;
    }
}
