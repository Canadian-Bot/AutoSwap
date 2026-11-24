<?php

namespace App\Support;

use App\Models\Car;
use Illuminate\Support\Collection;

/** Session-backed list of the last few car ids a visitor opened (most recent first). */
class RecentlyViewed
{
    public const KEY = 'recently_viewed_cars';

    public const LIMIT = 8;

    public static function push(Car $car): void
    {
        $ids = collect(session(self::KEY, []))
            ->reject(fn ($id) => (int) $id === $car->id)
            ->prepend($car->id)
            ->take(self::LIMIT)
            ->values()
            ->all();

        session([self::KEY => $ids]);
    }

    /** @return array<int, int> */
    public static function ids(): array
    {
        return array_map('intval', session(self::KEY, []));
    }

    /** @return Collection<int, Car> publicly visible cars, in viewing order */
    public static function cars(): Collection
    {
        $ids = self::ids();

        if ($ids === []) {
            return collect();
        }

        $cars = Car::query()->publiclyVisible()->with(['coverImage', 'seller'])->whereIn('id', $ids)->get()->keyBy('id');

        return collect($ids)->map(fn ($id) => $cars->get($id))->filter()->values();
    }
}
