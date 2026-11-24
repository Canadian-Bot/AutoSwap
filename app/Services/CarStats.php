<?php

namespace App\Services;

use App\Models\Car;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Per-car daily views and saves (car_daily_stats), and the series and period totals the dashboard charts use.
 * Rows are only created on the days something happens; series are zero-filled here.
 */
class CarStats
{
    public const TABLE = 'car_daily_stats';

    public function recordView(Car $car): void
    {
        $this->bump($car->id, 'views');
    }

    public function recordSave(Car $car): void
    {
        $this->bump($car->id, 'saves');
    }

    /** Atomic "insert today's row or add one" (INSERT ... ON CONFLICT DO UPDATE). */
    private function bump(int $carId, string $column): void
    {
        DB::table(self::TABLE)->upsert(
            [['car_id' => $carId, 'date' => today()->toDateString(), 'views' => $column === 'views' ? 1 : 0, 'saves' => $column === 'saves' ? 1 : 0]],
            ['car_id', 'date'],
            [$column => DB::raw(self::TABLE.".{$column} + 1")],
        );
    }

    /**
     * Daily totals over the cars matched by $cars for the last $days days (today included), zero-filled.
     *
     * @param  Builder<Car>  $cars  a query selecting the cars (only its ids are used, as a subquery)
     * @return array{dates: list<string>, views: list<int>, saves: list<int>}
     */
    public function series(Builder $cars, int $days): array
    {
        $from = today()->subDays($days - 1);

        $rows = DB::table(self::TABLE)
            ->whereIn('car_id', (clone $cars)->select('cars.id'))
            ->where('date', '>=', $from->toDateString())
            ->groupBy('date')
            ->selectRaw('date, sum(views) as views, sum(saves) as saves')
            ->get()
            ->keyBy(fn ($r) => substr((string) $r->date, 0, 10));

        $out = ['dates' => [], 'views' => [], 'saves' => []];

        for ($d = $from->copy(); $d->lte(today()); $d->addDay()) {
            $key = $d->toDateString();
            $out['dates'][] = $key;
            $out['views'][] = (int) ($rows[$key]->views ?? 0);
            $out['saves'][] = (int) ($rows[$key]->saves ?? 0);
        }

        return $out;
    }

    /**
     * Per-car daily views for the given car ids over the last $days days, zero-filled, in one query.
     *
     * @param  array<int, int>  $carIds
     * @return Collection<int, list<int>> car id => daily views
     */
    public function viewsPerCar(array $carIds, int $days): Collection
    {
        if ($carIds === []) {
            return collect();
        }

        $from = today()->subDays($days - 1);
        $rows = DB::table(self::TABLE)
            ->whereIn('car_id', $carIds)
            ->where('date', '>=', $from->toDateString())
            ->get(['car_id', 'date', 'views'])
            ->groupBy('car_id');

        return collect($carIds)->mapWithKeys(function (int $id) use ($rows, $from, $days) {
            $byDate = collect($rows->get($id, []))->mapWithKeys(fn ($r) => [substr((string) $r->date, 0, 10) => (int) $r->views]);
            $series = [];
            for ($i = 0; $i < $days; $i++) {
                $series[] = (int) ($byDate[$from->copy()->addDays($i)->toDateString()] ?? 0);
            }

            return [$id => $series];
        });
    }

    /** First day of the current window of $days days (today included). */
    public static function windowStart(int $days): Carbon
    {
        return today()->subDays($days - 1);
    }

    /**
     * Change of $current against $previous. Returns null when there is no previous value to compare
     * with (shown as "New" instead of a division by zero).
     *
     * @return array{percent: ?int, direction: 'up'|'down'|'flat', new: bool}
     */
    public static function change(int $current, int $previous): array
    {
        if ($previous <= 0) {
            return ['percent' => null, 'direction' => $current > 0 ? 'up' : 'flat', 'new' => $current > 0];
        }

        $pct = (int) round(($current - $previous) / $previous * 100);

        return ['percent' => $pct, 'direction' => $pct > 0 ? 'up' : ($pct < 0 ? 'down' : 'flat'), 'new' => false];
    }
}
