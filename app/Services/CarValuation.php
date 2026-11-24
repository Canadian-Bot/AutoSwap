<?php

namespace App\Services;

use App\Enums\CarCondition;
use App\Enums\CarStatus;
use App\Models\Car;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Estimates a car's value from comparable listings in the database.
 *
 * Used by both the "What is my car worth?" price guide and the swap value checker.
 * Comparables are tried from most to least specific; the first tier with at least
 * MIN_COMPARABLES matches wins. When nothing comparable exists, estimate() returns null
 * ("not enough data"). Each comparable is first normalised to the target year (and condition,
 * when given) and weighted by how close its year is; see normalise(). Results are estimates, not appraisals.
 */
class CarValuation
{
    public const MIN_COMPARABLES = 2;

    /** Statuses that represent a real asking/sold price (inactive listings are ignored). */
    private const STATUSES = [CarStatus::Active, CarStatus::Reserved, CarStatus::Sold];

    public function estimate(string $make, string $model, int $year, ?CarCondition $condition = null): ?ValuationResult
    {
        $make = trim($make);
        $model = trim($model);

        if ($make === '' || $year < 1980) {
            return null;
        }

        $tiers = [];

        if ($model !== '') {
            if ($condition) {
                $tiers[] = ['Same make, model and condition, within 2 years', fn (Builder $q) => $q
                    ->whereRaw('lower(model) = ?', [mb_strtolower($model)])
                    ->whereBetween('year', [$year - 2, $year + 2])
                    ->where('condition', $condition->value)];
            }
            $tiers[] = ['Same make and model, within 2 years', fn (Builder $q) => $q
                ->whereRaw('lower(model) = ?', [mb_strtolower($model)])
                ->whereBetween('year', [$year - 2, $year + 2])];
            $tiers[] = ['Same make and model, within 5 years', fn (Builder $q) => $q
                ->whereRaw('lower(model) = ?', [mb_strtolower($model)])
                ->whereBetween('year', [$year - 5, $year + 5])];
        }

        $tiers[] = ['Same make, within 3 years', fn (Builder $q) => $q
            ->whereBetween('year', [$year - 3, $year + 3])];

        foreach ($tiers as [$basis, $constrain]) {
            $comparables = $this->comparables($make, $constrain);

            if ($comparables->count() >= self::MIN_COMPARABLES) {
                $points = $this->normalise($comparables, $year, $condition);

                return new ValuationResult(
                    low: $this->percentile($points, 25),
                    median: $this->percentile($points, 50),
                    high: $this->percentile($points, 75),
                    sampleSize: $comparables->count(),
                    basis: $basis,
                    broadMatch: $basis === 'Same make, within 3 years',
                );
            }
        }

        return null;
    }

    /**
     * Cars open to swap whose price is within ±$tolerance of $valueKobo, closest first.
     *
     * @return Collection<int, Car>
     */
    public function swapMatches(int $valueKobo, float $tolerance = 0.30, int $limit = 6, ?int $excludeUserId = null): Collection
    {
        $min = (int) floor($valueKobo * (1 - $tolerance));
        $max = (int) ceil($valueKobo * (1 + $tolerance));

        return Car::query()
            ->with(['coverImage', 'seller'])
            ->where('status', CarStatus::Active)
            ->where('open_to_swap', true)
            ->whereBetween('price', [$min, $max])
            ->when($excludeUserId, fn ($q) => $q->where('user_id', '!=', $excludeUserId))
            ->orderByRaw('abs(price - ?)', [$valueKobo])
            ->limit($limit)
            ->get();
    }

    /**
     * Top-up between the user's car value and a target car's price.
     * Positive amount: the user (buyer) pays; negative: the other seller pays.
     *
     * @return array{amount:int, direction:string}
     */
    public static function topUp(int $myValueKobo, int $theirPriceKobo): array
    {
        $diff = $theirPriceKobo - $myValueKobo;

        return [
            'amount' => abs($diff),
            'direction' => $diff > 0 ? 'buyer_pays' : ($diff < 0 ? 'seller_pays' : 'even'),
        ];
    }

    /** @return Collection<int, Car> comparable listings (price, year, condition only) */
    private function comparables(string $make, callable $constrain): Collection
    {
        $query = Car::query()
            ->select(['price', 'year', 'condition'])
            ->whereRaw('lower(make) = ?', [mb_strtolower($make)])
            ->whereIn('status', array_map(fn ($s) => $s->value, self::STATUSES));

        $constrain($query);

        return $query->get();
    }

    /**
     * Turns comparables into weighted price points for the target car, sorted by value.
     *
     * - Age: price * (1 - rate) ^ (comparable year - target year), so a newer comparable is
     *   depreciated down to the target year and an older one is scaled up.
     * - Condition (only when the target condition is known): one step per level of difference,
     *   Brand new > Foreign used (Tokunbo) > Nigerian used.
     * - Weight: 1 / (1 + year gap), so comparables from the same year count most.
     *
     * @return list<array{value: float, weight: float}>
     */
    private function normalise(Collection $comparables, int $year, ?CarCondition $condition): array
    {
        $rate = min(0.5, max(0.0, (float) config('autoswap.valuation.depreciation_per_year', 0.10)));
        $step = min(0.5, max(0.0, (float) config('autoswap.valuation.condition_step', 0.15)));

        $points = $comparables->map(function (Car $car) use ($year, $condition, $rate, $step) {
            $gap = (int) $car->year - $year;
            $value = (int) $car->price * (1 - $rate) ** $gap;

            if ($condition && $car->condition instanceof CarCondition) {
                $levels = self::conditionRank($condition) - self::conditionRank($car->condition);
                $value *= (1 + $step) ** $levels;
            }

            return ['value' => $value, 'weight' => 1 / (1 + abs($gap))];
        })->sortBy('value')->values()->all();

        return $points;
    }

    private static function conditionRank(CarCondition $condition): int
    {
        return match ($condition) {
            CarCondition::BrandNew => 2,
            CarCondition::ForeignUsed => 1,
            CarCondition::NigerianUsed => 0,
        };
    }

    /**
     * Weighted percentile of points sorted by value, rounded to the nearest ₦10,000.
     * Each point sits at the midpoint of its share of the total weight; values in between are
     * interpolated linearly and values beyond the first/last midpoint are clamped.
     *
     * @param  list<array{value: float, weight: float}>  $points
     */
    private function percentile(array $points, int $p): int
    {
        $total = array_sum(array_column($points, 'weight'));
        $target = $p / 100;

        $positions = [];
        $cumulative = 0.0;
        foreach ($points as $point) {
            $positions[] = ($cumulative + $point['weight'] / 2) / $total;
            $cumulative += $point['weight'];
        }

        $last = count($points) - 1;
        if ($target <= $positions[0]) {
            $value = $points[0]['value'];
        } elseif ($target >= $positions[$last]) {
            $value = $points[$last]['value'];
        } else {
            $i = 0;
            while ($positions[$i + 1] < $target) {
                $i++;
            }
            $share = ($target - $positions[$i]) / ($positions[$i + 1] - $positions[$i]);
            $value = $points[$i]['value'] + ($points[$i + 1]['value'] - $points[$i]['value']) * $share;
        }

        return $this->round((int) round($value));
    }

    private function round(int $kobo): int
    {
        $step = 10_000 * 100; // ₦10,000 in kobo

        return (int) (round($kobo / $step) * $step);
    }
}
