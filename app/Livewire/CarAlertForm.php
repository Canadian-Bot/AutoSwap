<?php

namespace App\Livewire;

use App\Models\CarAlert;
use App\Support\Naira;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * Saves a "tell me when a matching car is listed" request.
 * Note: alert emails are not sent yet; requests are only stored.
 */
class CarAlertForm extends Component
{
    public string $email = '';

    public string $make = '';

    public string $model = '';

    /** Maximum price in naira (stored as kobo). */
    public ?int $max_price = null;

    public string $state = '';

    public bool $saved = false;

    public function mount(): void
    {
        $this->email = (string) auth()->user()?->email;
    }

    public function save(): void
    {
        $data = $this->validate([
            'email' => ['required', 'email:rfc', 'max:255'],
            'make' => ['nullable', 'string', 'max:50'],
            'model' => ['nullable', 'string', 'max:50'],
            'max_price' => ['nullable', 'integer', 'min:100000', 'max:2000000000'],
            'state' => ['nullable', Rule::in(config('autoswap.states'))],
        ], [
            'max_price.min' => 'Enter a maximum price of at least ₦100,000.',
        ]);

        CarAlert::create([
            'user_id' => auth()->id(),
            'email' => mb_strtolower($data['email']),
            'make' => $data['make'] ?: null,
            'model' => $data['model'] ?: null,
            'max_price' => $data['max_price'] ? Naira::toKobo($data['max_price']) : null,
            'state' => $data['state'] ?: null,
        ]);

        $this->reset('make', 'model', 'max_price', 'state');
        $this->saved = true;
    }

    public function render()
    {
        return view('livewire.car-alert-form', [
            'states' => config('autoswap.states'),
        ]);
    }
}
