<?php

namespace App\Support;

/**
 * Money helpers. All amounts are stored as integer kobo (1 NGN = 100 kobo),
 * which is also the unit Paystack expects.
 */
class Naira
{
    /** Format kobo as "₦12,500,000" (kobo shown only when non-zero). */
    public static function format(?int $kobo, bool $showKobo = false): string
    {
        $kobo ??= 0;
        $naira = $kobo / 100;
        $decimals = ($showKobo || $kobo % 100 !== 0) ? 2 : 0;

        return ($naira < 0 ? '-' : '').'₦'.number_format(abs($naira), $decimals);
    }

    /** Compact form for tight UI spots: ₦12.5M, ₦850K. */
    public static function compact(?int $kobo): string
    {
        $naira = ($kobo ?? 0) / 100;

        return match (true) {
            $naira >= 1_000_000_000 => '₦'.rtrim(rtrim(number_format($naira / 1_000_000_000, 1), '0'), '.').'B',
            $naira >= 1_000_000 => '₦'.rtrim(rtrim(number_format($naira / 1_000_000, 1), '0'), '.').'M',
            $naira >= 1_000 => '₦'.rtrim(rtrim(number_format($naira / 1_000, 1), '0'), '.').'K',
            default => '₦'.number_format($naira),
        };
    }

    public static function toKobo(int|float|string $naira): int
    {
        return (int) round(((float) $naira) * 100);
    }

    public static function toNaira(int $kobo): float
    {
        return $kobo / 100;
    }
}
