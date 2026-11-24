<?php

namespace App\Enums;

enum CarCondition: string
{
    case BrandNew = 'brand_new';
    case ForeignUsed = 'foreign_used';
    case NigerianUsed = 'nigerian_used';

    public function label(): string
    {
        return match ($this) {
            self::BrandNew => 'Brand New',
            self::ForeignUsed => 'Foreign Used (Tokunbo)',
            self::NigerianUsed => 'Nigerian Used',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::BrandNew => 'Brand New',
            self::ForeignUsed => 'Tokunbo',
            self::NigerianUsed => 'Naija Used',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all();
    }
}
