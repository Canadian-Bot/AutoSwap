<?php

namespace App\Support;

class WhatsApp
{
    /**
     * Build a wa.me link. Nigerian local numbers (0803...) are converted to 234803...
     * Returns null when the number is empty or invalid.
     */
    public static function link(?string $number, ?string $message = null): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $number);

        if ($digits === '' || strlen($digits) < 8) {
            return null;
        }

        if (str_starts_with($digits, '0') && strlen($digits) === 11) {
            $digits = '234'.substr($digits, 1);
        }

        return 'https://wa.me/'.$digits.($message ? '?text='.rawurlencode($message) : '');
    }

    /** The site's own support WhatsApp link (config autoswap.whatsapp), or null when unset. */
    public static function site(?string $message = null): ?string
    {
        return self::link(config('autoswap.whatsapp'), $message);
    }
}
