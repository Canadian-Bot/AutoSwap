<?php

namespace App\Enums;

enum CarStatus: string
{
    case Active = 'active';
    case Reserved = 'reserved';
    case Sold = 'sold';
    case Inactive = 'inactive';   // draft / taken offline by the seller
    case Pending = 'pending';     // submitted, waiting for admin review
    case Rejected = 'rejected';   // review failed; the seller sees rejection_reason

    public function label(): string
    {
        return match ($this) {
            self::Inactive => 'Draft',
            self::Pending => 'Pending review',
            self::Rejected => 'Rejected',
            default => ucfirst($this->value),
        };
    }

    /** Flux badge colour for status badges. */
    public function color(): string
    {
        return match ($this) {
            self::Active => 'green',
            self::Reserved => 'amber',
            self::Sold => 'zinc',
            self::Inactive => 'zinc',
            self::Pending => 'sky',
            self::Rejected => 'red',
        };
    }

    /** Statuses that are visible in public browsing. */
    public static function publiclyVisible(): array
    {
        return [self::Active->value, self::Reserved->value];
    }

    /** Statuses whose detail page anyone may open (sold cars show a "sold" banner). */
    public static function publicDetail(): array
    {
        return [self::Active, self::Reserved, self::Sold];
    }

    /** Never shown to the public: only the owner and admins can open these. */
    public function isHidden(): bool
    {
        return ! in_array($this, self::publicDetail(), true);
    }

    /** Whether this status is publicly visible in listings. */
    public function isPubliclyVisible(): bool
    {
        return in_array($this->value, self::publiclyVisible(), true);
    }
}
