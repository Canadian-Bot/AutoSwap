<?php

namespace App\Enums;

/**
 * Pages that can show a hero slideshow. To add a page, add a case here and
 * drop <x-hero-slider page="..."> into that page's view.
 */
enum HeroPage: string
{
    case Home = 'home';
    case Cars = 'cars';
    case Guides = 'guides';

    public function label(): string
    {
        return match ($this) {
            self::Home => 'Home page',
            self::Cars => 'Browse cars',
            self::Guides => 'Guides',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $p) => [$p->value => $p->label()])->all();
    }
}
