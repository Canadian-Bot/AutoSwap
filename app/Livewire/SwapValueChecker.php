<?php

namespace App\Livewire;

use App\Livewire\Concerns\ValuesACar;
use App\Enums\CarStatus;
use App\Models\Car;
use App\Services\CarValuation;
use Illuminate\Support\Collection;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Estimate the user's car value and list cars open to swap within ±30% of it,
 * showing the estimated cash top-up and who would pay it.
 */
class SwapValueChecker extends Component
{
    use ValuesACar;

    /** @var array<string, mixed>|null */
    public ?array $estimate = null;

    /** @var array<int, int> Set by check() only (locked, so the browser can't ask for other cars). */
    #[Locked]
    public array $matchIds = [];

    public bool $checked = false;

    public function check(CarValuation $valuation): void
    {
        $this->validate($this->carRules());

        $result = $valuation->estimate($this->make, $this->model, (int) $this->year, $this->conditionEnum());

        $this->estimate = $result?->toArray();
        $this->matchIds = $result
            ? $valuation->swapMatches($result->median, 0.30, 6, auth()->id())->pluck('id')->all()
            : [];
        $this->checked = true;
    }

    /** @return Collection<int, array{car: Car, topup: array{amount:int, direction:string}}> */
    public function getMatchesProperty(): Collection
    {
        if (! $this->estimate || $this->matchIds === []) {
            return collect();
        }

        $cars = Car::with(['coverImage', 'seller'])->whereIn('id', $this->matchIds)
            ->where('status', CarStatus::Active) // a match may have been sold or taken down since
            ->get()->keyBy('id');

        return collect($this->matchIds)
            ->map(fn ($id) => $cars->get($id))
            ->filter()
            ->map(fn (Car $car) => ['car' => $car, 'topup' => CarValuation::topUp($this->estimate['median'], $car->price)])
            ->values();
    }

    public function render()
    {
        return view('livewire.swap-value-checker');
    }
}
