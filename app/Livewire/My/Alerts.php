<?php

namespace App\Livewire\My;

use App\Models\CarAlert;
use App\Support\Naira;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
#[Title('My Car Alerts')]
class Alerts extends Component
{
    use WithPagination;

    public string $filter = 'all'; // all, active, inactive

    public ?int $editingId = null;
    public array $editData = [];

    public function mount(): void
    {
        $this->filter = request()->query('filter', 'all');
    }

    public function startEdit(int $alertId): void
    {
        $alert = CarAlert::where('user_id', Auth::id())->findOrFail($alertId);
        $this->editingId = $alertId;
        $this->editData = [
            'make' => $alert->make ?? '',
            'model' => $alert->model ?? '',
            'max_price' => $alert->max_price ? Naira::toNaira($alert->max_price) : '',
            'state' => $alert->state ?? '',
            'active' => $alert->active,
        ];
    }

    public function cancelEdit(): void
    {
        $this->editingId = null;
        $this->editData = [];
    }

    public function saveEdit(int $alertId): void
    {
        $alert = CarAlert::where('user_id', Auth::id())->findOrFail($alertId);

        $data = $this->validate([
            'editData.make' => ['nullable', 'string', 'max:50'],
            'editData.model' => ['nullable', 'string', 'max:50'],
            'editData.max_price' => ['nullable', 'integer', 'min:100000', 'max:2000000000'],
            'editData.state' => ['nullable', 'string', 'max:50'],
            'editData.active' => ['boolean'],
        ], [
            'editData.max_price.min' => 'Enter a maximum price of at least ₦100,000.',
        ]);

        $alert->update([
            'make' => $data['editData']['make'] ?: null,
            'model' => $data['editData']['model'] ?: null,
            'max_price' => $data['editData']['max_price'] ? Naira::toKobo($data['editData']['max_price']) : null,
            'state' => $data['editData']['state'] ?: null,
            'active' => $data['editData']['active'],
        ]);

        $this->dispatch('notify', message: 'Alert updated.', type: 'success');
        $this->cancelEdit();
    }

    public function toggleActive(int $alertId): void
    {
        $alert = CarAlert::where('user_id', Auth::id())->findOrFail($alertId);
        $alert->update(['active' => !$alert->active]);
        $this->dispatch('notify', message: $alert->active ? 'Alert activated.' : 'Alert paused.', type: 'success');
    }

    public function delete(int $alertId): void
    {
        $alert = CarAlert::where('user_id', Auth::id())->findOrFail($alertId);
        $alert->delete();
        $this->dispatch('notify', message: 'Alert deleted.', type: 'success');
    }

    public function render()
    {
        $query = CarAlert::query()
            ->where('user_id', Auth::id())
            ->latest();

        if ($this->filter === 'active') {
            $query->where('active', true);
        } elseif ($this->filter === 'inactive') {
            $query->where('active', false);
        }

        $alerts = $query->paginate(10);

        return view('livewire.my.alerts', [
            'alerts' => $alerts,
            'states' => config('autoswap.states'),
        ]);
    }
}