<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Admin-editable settings. Each one maps onto a config key, so existing code that reads
 * config('autoswap.featured_price') etc. automatically uses the admin's value. .env/config stays the default.
 */
class SiteSettings
{
    private const CACHE_KEY = 'site-settings';

    /** key => [config path, type] */
    public const DEFINITIONS = [
        'featured_price' => ['autoswap.featured_price', 'int'],
        'ad_cost_per_click' => ['autoswap.ads.cost_per_click', 'float'],
        'deposit_percent' => ['autoswap.deposit_percent', 'int'],
        'hero_interval' => ['autoswap.hero_interval', 'int'],
        'whatsapp' => ['autoswap.whatsapp', 'string'],
        'support_email' => ['autoswap.support_email', 'string'],
        'support_phone' => ['autoswap.support_phone', 'string'],
        'live_chat_enabled' => ['autoswap.live_chat.enabled', 'bool'],
        'live_chat_on_account' => ['autoswap.live_chat.on_account_pages', 'bool'],
        'live_chat_code' => ['autoswap.live_chat.code', 'string'],
    ];

    /** Saved values only (key => value), cached until the next save. */
    public static function stored(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, fn () => Setting::query()->pluck('value', 'key')->all());
    }

    /** Current effective values: saved value, else the config default. */
    public static function current(): array
    {
        return collect(self::DEFINITIONS)->mapWithKeys(fn ($def, $key) => [$key => config($def[0])])->all();
    }

    /** Push saved values into config. Called on boot; silent if the table doesn't exist yet (fresh install). */
    public static function apply(): void
    {
        try {
            // Cached after the first read, so this costs no query per request.
            foreach (self::stored() as $key => $value) {
                if (isset(self::DEFINITIONS[$key])) {
                    config([self::DEFINITIONS[$key][0] => self::cast($value, self::DEFINITIONS[$key][1])]);
                }
            }
        } catch (Throwable) {
            // No database yet (e.g. during installation): keep config defaults.
        }
    }

    /**
     * Save settings, apply them immediately and return the keys whose value changed.
     *
     * @param  array<string, mixed>  $values
     * @return list<string>
     */
    public static function save(array $values): array
    {
        $before = self::current();
        $changed = [];

        foreach ($values as $key => $value) {
            if (! isset(self::DEFINITIONS[$key])) {
                continue;
            }
            $value = self::cast($value, self::DEFINITIONS[$key][1]);
            Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
            config([self::DEFINITIONS[$key][0] => $value]);
            if ($before[$key] !== $value) {
                $changed[] = $key;
            }
        }

        Cache::forget(self::CACHE_KEY);

        return $changed;
    }

    private static function cast(mixed $value, string $type): mixed
    {
        return match ($type) {
            'int' => (int) $value,
            'float' => (float) $value,
            'bool' => (bool) $value,
            default => $value === null ? '' : trim((string) $value),
        };
    }
}
