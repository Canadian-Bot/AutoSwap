<?php

namespace App\Livewire;

use App\Enums\CarCondition;
use App\Enums\Transmission;
use App\Models\Car;
use App\Models\User;
use App\Support\Naira;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Public car search at /cars. Every filter is bound to the query string, using the same
 * parameter names as the home page links (prices in naira, stored in kobo).
 */
#[Layout('components.layouts.public')]
#[Title('Browse cars')]
class CarBrowse extends Component
{
    use WithPagination;

    public const PER_PAGE = 12;

    public const SORTS = [
        'newest' => 'Newest first',
        'price_asc' => 'Price: low to high',
        'price_desc' => 'Price: high to low',
        'year_desc' => 'Year: newest',
        'mileage_asc' => 'Mileage: lowest',
    ];

    /** Filter properties and their chip labels. */
    private const FILTERS = [
        'q' => 'Keyword', 'make' => 'Make', 'model' => 'Model', 'body_type' => 'Body', 'condition' => 'Condition',
        'state' => 'State', 'min_price' => 'Min price', 'max_price' => 'Max price', 'year_min' => 'From year',
        'year_max' => 'To year', 'transmission' => 'Transmission', 'fuel_type' => 'Fuel', 'open_to_swap' => 'Open to swap',
        'price_drop' => 'Price drop', 'seller' => 'Seller',
    ];

    #[Url(except: '')] public string $q = '';
    #[Url(except: '')] public string $make = '';
    #[Url(except: '')] public string $model = '';
    #[Url(except: '')] public string $body_type = '';
    #[Url(except: '')] public string $condition = '';
    #[Url(except: '')] public string $state = '';
    #[Url(except: '')] public string $min_price = '';
    #[Url(except: '')] public string $max_price = '';
    #[Url(except: '')] public string $year_min = '';
    #[Url(except: '')] public string $year_max = '';
    #[Url(except: '')] public string $transmission = '';
    #[Url(except: '')] public string $fuel_type = '';
    #[Url(except: false)] public bool $open_to_swap = false;
    #[Url(except: false)] public bool $price_drop = false;
    #[Url(except: '')] public string $seller = '';
    #[Url(except: 'newest')] public string $sort = 'newest';

    public function updated(string $property): void
    {
        if (array_key_exists($property, self::FILTERS) || $property === 'sort') {
            $this->resetPage();
        }

        if ($property === 'make') {
            $this->model = '';
        }
    }

    public function removeFilter(string $key): void
    {
        if (! array_key_exists($key, self::FILTERS)) {
            return;
        }

        $this->reset($key);
        if ($key === 'make') {
            $this->model = '';
        }
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(array_keys(self::FILTERS));
        $this->resetPage();
    }

    /** Base query: publicly visible cars with every active filter applied. */
    public function filteredQuery(): Builder
    {
        $num = fn (string $v): ?int => is_numeric($v) && (int) $v >= 0 ? (int) $v : null;
        $condition = CarCondition::tryFrom($this->condition);
        $transmission = Transmission::tryFrom($this->transmission);

        return Car::query()->publiclyVisible()
            ->when(trim($this->q) !== '', function (Builder $query) {
                foreach (preg_split('/\s+/', trim($this->q)) as $word) {
                    $like = '%'.str_replace(['%', '_'], '', $word).'%';
                    $query->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('make', 'like', $like)->orWhere('model', 'like', $like));
                }
            })
            ->when($this->make !== '', fn ($q) => $q->where('make', $this->make))
            ->when($this->model !== '', fn ($q) => $q->where('model', $this->model))
            ->when($this->body_type !== '', fn ($q) => $q->where('body_type', $this->body_type))
            ->when($condition, fn ($q) => $q->where('condition', $condition->value))
            ->when($this->state !== '', fn ($q) => $q->where('state', $this->state))
            ->when($num($this->min_price) !== null, fn ($q) => $q->where('price', '>=', Naira::toKobo($num($this->min_price))))
            ->when($num($this->max_price) !== null, fn ($q) => $q->where('price', '<=', Naira::toKobo($num($this->max_price))))
            ->when($num($this->year_min) !== null, fn ($q) => $q->where('year', '>=', $num($this->year_min)))
            ->when($num($this->year_max) !== null, fn ($q) => $q->where('year', '<=', $num($this->year_max)))
            ->when($transmission, fn ($q) => $q->where('transmission', $transmission->value))
            ->when($this->fuel_type !== '', fn ($q) => $q->where('fuel_type', $this->fuel_type))
            ->when($this->open_to_swap, fn ($q) => $q->where('open_to_swap', true))
            ->when($this->price_drop, fn ($q) => $q->priceDropped())
            ->when($num($this->seller), fn ($q) => $q->where('user_id', $num($this->seller)));
    }

    private function applySort(Builder $query): Builder
    {
        return match ($this->sort) {
            'price_asc' => $query->orderBy('price')->orderByDesc('id'),
            'price_desc' => $query->orderByDesc('price')->orderByDesc('id'),
            'year_desc' => $query->orderByDesc('year')->orderByDesc('created_at'),
            'mileage_asc' => $query->orderBy('mileage_km')->orderByDesc('id'),
            default => $query->orderByFeatured()->orderByDesc('id'),
        };
    }

    #[Computed]
    public function makes(): Collection
    {
        return Car::query()->publiclyVisible()->distinct()->orderBy('make')->pluck('make');
    }

    /** Models available for the selected make (empty until a make is chosen). */
    #[Computed]
    public function models(): Collection
    {
        if ($this->make === '') {
            return collect();
        }

        return Car::query()->publiclyVisible()->where('make', $this->make)->distinct()->orderBy('model')->pluck('model');
    }

    #[Computed]
    public function sellerName(): ?string
    {
        return is_numeric($this->seller) ? User::whereKey((int) $this->seller)->value('name') : null;
    }

    /** @return array<int, array{key:string, label:string}> */
    public function activeFilters(): array
    {
        $chips = [];

        foreach (self::FILTERS as $key => $label) {
            $value = $this->{$key};
            if ($value === '' || $value === false) {
                continue;
            }

            $display = match ($key) {
                'min_price', 'max_price' => is_numeric($value) ? Naira::format(Naira::toKobo($value)) : $value,
                'condition' => CarCondition::tryFrom($value)?->label() ?? $value,
                'transmission' => Transmission::tryFrom($value)?->label() ?? $value,
                'open_to_swap', 'price_drop' => null,
                'seller' => $this->sellerName ?? '#'.$value,
                'q' => '“'.$value.'”',
                default => $value,
            };

            $chips[] = ['key' => $key, 'label' => $display === null ? $label : "{$label}: {$display}"];
        }

        return $chips;
    }

    public function render()
    {
        $cars = $this->applySort($this->filteredQuery())
            ->with(['coverImage', 'seller' => function ($q) {
                $q->withKycVerified();
            }])
            ->paginate(self::PER_PAGE);

        return view('livewire.car-browse', [
            'cars' => $cars,
            'chips' => $this->activeFilters(),
            'sorts' => self::SORTS,
            'conditions' => CarCondition::options(),
            'transmissions' => collect(Transmission::cases())->mapWithKeys(fn ($t) => [$t->value => $t->label()]),
            'bodyTypes' => config('autoswap.body_types'),
            'fuelTypes' => config('autoswap.fuel_types'),
            'states' => config('autoswap.states'),
            'years' => range(now()->year + 1, 1995),
            'popularMakes' => Car::query()->publiclyVisible()->select('make')->selectRaw('count(*) as total')
                ->groupBy('make')->orderByDesc('total')->limit(5)->pluck('make'),
        ]);
    }
}
