<?php

namespace Tests\Feature;

use App\Enums\CarCondition;
use App\Enums\CarStatus;
use App\Models\Car;
use App\Models\User;
use App\Services\CarValuation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Tests for the shared valuation service (needs the database for comparables). */
class CarValuationTest extends TestCase
{
    use RefreshDatabase;

    private function car(string $make, string $model, int $year, int $naira, array $extra = []): Car
    {
        return Car::factory()->create(array_merge([
            'make' => $make, 'model' => $model, 'year' => $year, 'price' => $naira * 100,
            'condition' => CarCondition::ForeignUsed,
        ], $extra));
    }

    public function test_estimates_low_median_high_from_same_model_comparables(): void
    {
        $this->car('Toyota', 'Corolla', 2015, 8_000_000);
        $this->car('Toyota', 'Corolla', 2016, 9_000_000);
        $this->car('Toyota', 'Corolla', 2014, 10_000_000);
        $this->car('Toyota', 'Camry', 2015, 50_000_000); // different model: ignored

        $result = app(CarValuation::class)->estimate('toyota', 'corolla', 2015);

        $this->assertNotNull($result);
        // Normalised to 2015 at 10%/year: 2015 ₦8M (weight 1), 2016 ₦9M -> ₦8.1M (weight ½),
        // 2014 ₦10M -> ₦11.11M (weight ½). The same-year listing dominates.
        $this->assertSame(3, $result->sampleSize);
        $this->assertSame(807_000_000, $result->median);
        $this->assertSame(800_000_000, $result->low);
        $this->assertSame(961_000_000, $result->high);
        $this->assertTrue($result->low <= $result->median && $result->median <= $result->high);
        $this->assertFalse($result->broadMatch);
    }

    public function test_prefers_matching_condition_when_enough_data(): void
    {
        $this->car('Honda', 'Accord', 2018, 15_000_000);
        $this->car('Honda', 'Accord', 2018, 16_000_000);
        $this->car('Honda', 'Accord', 2018, 9_000_000, ['condition' => CarCondition::NigerianUsed]);
        $this->car('Honda', 'Accord', 2017, 10_000_000, ['condition' => CarCondition::NigerianUsed]);

        $result = app(CarValuation::class)->estimate('Honda', 'Accord', 2018, CarCondition::NigerianUsed);

        // 2018 ₦9M (weight 1) and 2017 ₦10M scaled up to 2018 = ₦11.11M (weight ½).
        $this->assertSame(2, $result->sampleSize);
        $this->assertSame(970_000_000, $result->median);
        $this->assertStringContainsString('condition', $result->basis);
    }

    public function test_falls_back_to_make_and_year_range(): void
    {
        $this->car('Lexus', 'RX 350', 2019, 38_000_000);
        $this->car('Lexus', 'ES 350', 2020, 30_000_000);

        $result = app(CarValuation::class)->estimate('Lexus', 'GX 460', 2019);

        $this->assertNotNull($result);
        // 2019 ₦38M (weight 1) and 2020 ₦30M depreciated to 2019 = ₦27M (weight ½).
        $this->assertTrue($result->broadMatch);
        $this->assertSame(3_433_000_000, $result->median);
    }

    public function test_newer_comparables_are_depreciated_to_the_target_year(): void
    {
        // The real-data case that used to give ₦41.75M: a 2020 Camry at ₦21.5M and a 2025 Camry at ₦62M.
        $this->car('Toyota', 'Camry', 2020, 21_500_000);
        $this->car('Toyota', 'Camry', 2025, 62_000_000);

        foreach ([null, CarCondition::ForeignUsed] as $condition) {
            $result = app(CarValuation::class)->estimate('Toyota', 'Camry', 2020, $condition);

            $this->assertNotNull($result);
            $this->assertSame(2, $result->sampleSize);
            $this->assertSame('Same make and model, within 5 years', $result->basis);
            $this->assertGreaterThanOrEqual(18_000_000 * 100, $result->median);
            $this->assertLessThanOrEqual(26_000_000 * 100, $result->median);
            $this->assertSame(2_150_000_000, $result->low);
            $this->assertLessThan(41_750_000 * 100, $result->high);
        }
    }

    public function test_older_comparables_are_scaled_up_for_a_newer_target(): void
    {
        $this->car('Toyota', 'Corolla', 2018, 9_000_000);
        $this->car('Toyota', 'Corolla', 2018, 9_000_000);

        // Two years newer than every comparable: ₦9M / 0.9² = ₦11.11M.
        $result = app(CarValuation::class)->estimate('Toyota', 'Corolla', 2020);

        $this->assertSame(1_111_000_000, $result->median);
    }

    public function test_condition_difference_is_adjusted_one_step_per_level(): void
    {
        $this->car('Honda', 'Civic', 2019, 10_000_000); // Foreign used (Tokunbo)
        $this->car('Honda', 'Civic', 2019, 10_000_000);

        $valuation = app(CarValuation::class);

        $this->assertSame(1_150_000_000, $valuation->estimate('Honda', 'Civic', 2019, CarCondition::BrandNew)->median);
        $this->assertSame(870_000_000, $valuation->estimate('Honda', 'Civic', 2019, CarCondition::NigerianUsed)->median);
        $this->assertSame(1_000_000_000, $valuation->estimate('Honda', 'Civic', 2019, CarCondition::ForeignUsed)->median);
        $this->assertSame(1_000_000_000, $valuation->estimate('Honda', 'Civic', 2019)->median, 'No condition given: no adjustment');
    }

    public function test_depreciation_rate_is_configurable(): void
    {
        config(['autoswap.valuation.depreciation_per_year' => 0.0]);
        $this->car('Toyota', 'Corolla', 2018, 9_000_000);
        $this->car('Toyota', 'Corolla', 2018, 9_000_000);

        $this->assertSame(900_000_000, app(CarValuation::class)->estimate('Toyota', 'Corolla', 2020)->median);
    }

    public function test_returns_null_when_there_is_not_enough_data(): void
    {
        $this->car('Toyota', 'Camry', 2020, 20_000_000);

        $valuation = app(CarValuation::class);

        $this->assertNull($valuation->estimate('Tesla', 'Model 3', 2020));
        $this->assertNull($valuation->estimate('Toyota', 'Camry', 2020), 'A single comparable is not enough');
        $this->assertNull($valuation->estimate('Toyota', 'Camry', 2000), 'Years far outside the data');
    }

    public function test_ignores_inactive_listings_but_uses_sold_prices(): void
    {
        $this->car('Kia', 'Sorento', 2016, 9_000_000, ['status' => CarStatus::Inactive]);
        $this->car('Kia', 'Sorento', 2016, 8_000_000, ['status' => CarStatus::Sold]);
        $this->car('Kia', 'Sorento', 2016, 10_000_000);

        $result = app(CarValuation::class)->estimate('Kia', 'Sorento', 2016);

        $this->assertSame(2, $result->sampleSize);
        $this->assertSame(900_000_000, $result->median);
    }

    public function test_swap_matches_are_within_tolerance_open_to_swap_and_closest_first(): void
    {
        $me = User::factory()->create();
        $value = 10_000_000 * 100;

        $close = $this->car('Toyota', 'RAV4', 2018, 10_500_000, ['open_to_swap' => true]);
        $edge = $this->car('Honda', 'CR-V', 2017, 12_900_000, ['open_to_swap' => true]);
        $this->car('Lexus', 'RX 350', 2019, 14_000_000, ['open_to_swap' => true]); // > +30%
        $this->car('Kia', 'Sorento', 2016, 6_000_000, ['open_to_swap' => true]); // < -30%
        $this->car('Ford', 'Explorer', 2017, 10_000_000); // not open to swap
        $this->car('Toyota', 'Sienna', 2014, 10_000_000, ['open_to_swap' => true, 'status' => CarStatus::Reserved]);
        $this->car('Toyota', 'Venza', 2014, 10_100_000, ['open_to_swap' => true, 'user_id' => $me->id]); // mine

        $matches = app(CarValuation::class)->swapMatches($value, 0.30, 6, $me->id);

        $this->assertSame([$close->id, $edge->id], $matches->pluck('id')->all());
    }

    public function test_top_up_direction(): void
    {
        $this->assertSame(['amount' => 500, 'direction' => 'buyer_pays'], CarValuation::topUp(1_000, 1_500));
        $this->assertSame(['amount' => 300, 'direction' => 'seller_pays'], CarValuation::topUp(1_000, 700));
        $this->assertSame(['amount' => 0, 'direction' => 'even'], CarValuation::topUp(1_000, 1_000));
    }
}
