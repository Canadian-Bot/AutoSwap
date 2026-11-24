<?php

namespace Tests\Feature;

use App\Enums\CarCondition;
use App\Enums\CarStatus;
use App\Enums\Transmission;
use App\Livewire\CarBrowse;
use App\Models\Car;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CarBrowseTest extends TestCase
{
    use RefreshDatabase;

    /** Ids of the cars on the current page of the component, in display order. */
    private function ids($component): array
    {
        return $component->viewData('cars')->pluck('id')->all();
    }

    private function car(array $attrs): Car
    {
        return Car::factory()->create(array_merge([
            'make' => 'Kia', 'model' => 'Rio', 'year' => 2015, 'price' => 500_000_000, 'mileage_km' => 100_000,
            'condition' => CarCondition::NigerianUsed, 'transmission' => Transmission::Automatic, 'fuel_type' => 'Petrol',
            'body_type' => 'Sedan', 'state' => 'Oyo', 'open_to_swap' => false, 'previous_price' => null,
        ], $attrs));
    }

    public function test_page_renders_with_hero_banner_and_title(): void
    {
        $this->car(['title' => 'Visible Kia']);

        $this->get('/cars')->assertOk()
            ->assertSee('<title>Browse cars · AutoSwap</title>', false)
            ->assertSee('data-test="page-hero"', false)
            ->assertSee('Visible Kia')
            ->assertSee('data-test="results-count"', false);
    }

    public function test_each_filter_narrows_results(): void
    {
        $seller = User::factory()->create();
        $match = $this->car([
            'title' => 'Target Camry', 'make' => 'Toyota', 'model' => 'Camry', 'year' => 2019, 'price' => 2_000_000_000,
            'condition' => CarCondition::ForeignUsed, 'transmission' => Transmission::Manual, 'fuel_type' => 'Hybrid',
            'body_type' => 'SUV', 'state' => 'Lagos', 'open_to_swap' => true, 'previous_price' => 2_200_000_000,
            'user_id' => $seller->id,
        ]);
        $other = $this->car(['title' => 'Other Kia']);

        $cases = [
            ['q' => 'target'],
            ['q' => 'toyota cam'],
            ['make' => 'Toyota'],
            ['make' => 'Toyota', 'model' => 'Camry'],
            ['body_type' => 'SUV'],
            ['condition' => 'foreign_used'],
            ['state' => 'Lagos'],
            ['min_price' => '15000000'],
            ['max_price' => '6000000', 'expect_other' => true], // other car is ₦5M, target ₦20M
            ['year_min' => '2018'],
            ['year_max' => '2016', 'expect_other' => true],
            ['transmission' => 'manual'],
            ['fuel_type' => 'Hybrid'],
            ['open_to_swap' => true],
            ['price_drop' => true],
            ['seller' => (string) $seller->id],
        ];

        foreach ($cases as $params) {
            $expectOther = $params['expect_other'] ?? false;
            unset($params['expect_other']);

            $component = Livewire::withQueryParams($params)->test(CarBrowse::class);
            $expected = $expectOther ? [$other->id] : [$match->id];

            $this->assertSame($expected, $this->ids($component), 'Filter failed: '.json_encode($params));
        }
    }

    public function test_sorting(): void
    {
        $a = $this->car(['price' => 300_000_000, 'year' => 2012, 'mileage_km' => 50_000]);
        $b = $this->car(['price' => 900_000_000, 'year' => 2020, 'mileage_km' => 150_000]);
        $c = $this->car(['price' => 600_000_000, 'year' => 2016, 'mileage_km' => 10_000]);
        $a->forceFill(['created_at' => now()->subDays(3)])->save();
        $b->forceFill(['created_at' => now()->subDays(1)])->save();
        $c->forceFill(['created_at' => now()->subDays(2)])->save();

        $expected = [
            'newest' => [$b->id, $c->id, $a->id],
            'price_asc' => [$a->id, $c->id, $b->id],
            'price_desc' => [$b->id, $c->id, $a->id],
            'year_desc' => [$b->id, $c->id, $a->id],
            'mileage_asc' => [$c->id, $a->id, $b->id],
        ];

        foreach ($expected as $sort => $ids) {
            $this->assertSame($ids, $this->ids(Livewire::withQueryParams(['sort' => $sort])->test(CarBrowse::class)), "Sort {$sort}");
        }

        // Unknown sort falls back to newest
        $this->assertSame($expected['newest'], $this->ids(Livewire::withQueryParams(['sort' => 'bogus'])->test(CarBrowse::class)));
    }

    public function test_model_options_depend_on_make_and_reset_when_make_changes(): void
    {
        $this->car(['make' => 'Toyota', 'model' => 'Camry']);
        $this->car(['make' => 'Toyota', 'model' => 'Corolla']);
        $this->car(['make' => 'Honda', 'model' => 'Accord']);
        $this->car(['make' => 'Toyota', 'model' => 'Hidden Sold Model', 'status' => CarStatus::Sold]);

        $component = Livewire::test(CarBrowse::class);
        $this->assertSame([], $component->instance()->models->all());

        $component->set('make', 'Toyota');
        $this->assertSame(['Camry', 'Corolla'], $component->instance()->models->all());

        $component->set('model', 'Camry')->set('make', 'Honda')->assertSet('model', '');
        $this->assertSame(['Accord'], $component->instance()->models->all());
    }

    public function test_only_active_and_reserved_cars_are_listed(): void
    {
        $this->car(['title' => 'Active One']);
        $this->car(['title' => 'Reserved One', 'status' => CarStatus::Reserved]);
        $this->car(['title' => 'Sold One', 'status' => CarStatus::Sold]);
        $this->car(['title' => 'Inactive One', 'status' => CarStatus::Inactive]);

        $this->get('/cars')->assertOk()
            ->assertSee('Active One')->assertSee('Reserved One')
            ->assertDontSee('Sold One')->assertDontSee('Inactive One');
    }

    public function test_pagination_keeps_filters(): void
    {
        foreach (range(1, 14) as $i) {
            $this->car(['make' => 'Toyota', 'title' => "Toyota No {$i}"])->forceFill(['created_at' => now()->subMinutes($i)])->save();
        }
        $this->car(['make' => 'Honda', 'title' => 'Honda Intruder']);

        $page1 = $this->get('/cars?make=Toyota')->assertOk()->assertSee('14')->assertDontSee('Honda Intruder');
        $this->assertSame(CarBrowse::PER_PAGE, substr_count($page1->getContent(), 'wire:key="car-'));

        $page2 = $this->get('/cars?make=Toyota&page=2')->assertOk()->assertSee('Toyota No 13')->assertSee('Toyota No 14')->assertDontSee('Honda Intruder');
        $this->assertSame(2, substr_count($page2->getContent(), 'wire:key="car-'));

        // The paginator renders and moves pages via Livewire, with the filter kept in the URL state.
        Livewire::withQueryParams(['make' => 'Toyota'])->test(CarBrowse::class)
            ->call('nextPage')
            ->assertSet('make', 'Toyota')
            ->assertSee('Toyota No 13')
            ->assertDontSee('Honda Intruder');

        // Changing a filter goes back to page 1
        Livewire::withQueryParams(['make' => 'Toyota', 'page' => 2])->test(CarBrowse::class)
            ->set('sort', 'price_asc')
            ->assertSet('paginators.page', 1);
    }

    public function test_active_filter_chips_can_be_removed_and_cleared(): void
    {
        $this->car(['make' => 'Toyota', 'title' => 'Chip Camry', 'open_to_swap' => true]);

        $component = Livewire::withQueryParams(['make' => 'Toyota', 'open_to_swap' => 1, 'max_price' => '50000000'])->test(CarBrowse::class)
            ->assertSee('Make: Toyota')->assertSee('Open to swap')->assertSee('Max price: ₦50,000,000')
            ->assertSee('data-test="filter-count"', false);

        $component->call('removeFilter', 'make')->assertSet('make', '')->assertSet('open_to_swap', true);
        $component->call('clearFilters')->assertSet('open_to_swap', false)->assertSet('max_price', '')
            ->assertDontSee('data-test="active-filters"', false);

        // Unknown keys are ignored
        $component->call('removeFilter', 'sort')->assertSet('sort', 'newest');
    }

    public function test_empty_state_offers_clear_and_alert_link(): void
    {
        $this->car(['make' => 'Toyota']);

        Livewire::withQueryParams(['make' => 'Lamborghini'])->test(CarBrowse::class)
            ->assertSee('No cars match your search')
            ->assertSee('data-test="empty-state"', false)
            ->assertSee(route('home').'#alerts', false)
            ->assertSee('Clear all filters');
    }

    public function test_home_page_links_still_give_correct_results(): void
    {
        $seller = User::factory()->create();
        $target = $this->car([
            'title' => 'Linked Highlander', 'make' => 'Toyota', 'model' => 'Highlander', 'body_type' => 'SUV',
            'state' => 'Rivers', 'condition' => CarCondition::ForeignUsed, 'open_to_swap' => true,
            'price' => 3_100_000_000, 'user_id' => $seller->id,
        ]);
        $this->car(['title' => 'Unrelated Rio']);

        foreach ([
            ['make' => 'Toyota'],
            ['make' => 'Toyota', 'model' => 'Highlander'],          // hero suggestion pick
            ['body_type' => 'SUV'],                                   // body type tile
            ['min_price' => 20000000],                                // ₦20M+ budget tile
            ['state' => 'Rivers'],                                    // state list
            ['condition' => 'foreign_used'],                          // condition tab "view all"
            ['open_to_swap' => 1],                                    // swap showcase link
            ['seller' => $seller->id],                                // verified dealer tile
            ['q' => 'Highlander', 'max_price' => 50000000, 'state' => 'Rivers'], // hero search form
        ] as $params) {
            $this->get(route('cars.index', $params))->assertOk()
                ->assertSee('Linked Highlander')
                ->assertDontSee('Unrelated Rio');
        }

        $this->get(route('cars.index', ['min_price' => 5000000, 'max_price' => 10000000]))->assertOk()
            ->assertSee('Unrelated Rio')->assertDontSee('Linked Highlander');
    }

    public function test_results_eager_load_card_relations(): void
    {
        foreach (range(1, 6) as $i) {
            $this->car(['user_id' => User::factory()->create()->id]);
        }

        \DB::enableQueryLog();
        $this->get('/cars')->assertOk();
        $queries = count(\DB::getQueryLog());

        // Fixed number of queries regardless of how many cars are listed (no N+1 on seller/cover image).
        foreach (range(1, 6) as $i) {
            $this->car(['user_id' => User::factory()->create()->id]);
        }
        \DB::flushQueryLog();
        $this->get('/cars')->assertOk();

        $this->assertSame($queries, count(\DB::getQueryLog()));
    }
}
