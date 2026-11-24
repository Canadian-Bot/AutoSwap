<?php

namespace App\Livewire\Concerns;

use App\Enums\CarCondition;
use Illuminate\Validation\Rule;

/** Shared make/model/year/condition inputs for the valuation widgets. */
trait ValuesACar
{
    public string $make = '';

    public string $model = '';

    public ?int $year = null;

    public string $condition = '';

    protected function carRules(): array
    {
        return [
            'make' => ['required', 'string', 'max:50'],
            'model' => ['required', 'string', 'max:50'],
            'year' => ['required', 'integer', 'between:1980,'.(now()->year + 1)],
            'condition' => ['nullable', Rule::enum(CarCondition::class)],
        ];
    }

    protected function conditionEnum(): ?CarCondition
    {
        return $this->condition !== '' ? CarCondition::from($this->condition) : null;
    }
}
