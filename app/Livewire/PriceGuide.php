<?php

namespace App\Livewire;

use App\Livewire\Concerns\ValuesACar;
use App\Services\CarValuation;
use Livewire\Component;

/** "What is my car worth?" price guide. */
class PriceGuide extends Component
{
    use ValuesACar;

    /** @var array<string, mixed>|null */
    public ?array $result = null;

    public bool $checked = false;

    public function estimate(CarValuation $valuation): void
    {
        $this->validate($this->carRules());

        $this->result = $valuation->estimate($this->make, $this->model, (int) $this->year, $this->conditionEnum())?->toArray();
        $this->checked = true;
    }

    public function render()
    {
        return view('livewire.price-guide');
    }
}
