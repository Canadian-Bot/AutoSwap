<?php

use App\Enums\CarStatus;
use App\Jobs\ProcessCarAlerts;
use App\Models\Car;
use App\Notifications\ListingReviewed;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Volt\Component;
use Livewire\WithPagination;

/** Admin review queue for listings: approve (goes live) or reject with a reason the seller sees. */
new #[Layout('components.layouts.admin')] #[Title('Listings')] class extends Component {
    use WithPagination;

    public const FILTERS = ['pending' => 'Pending', 'active' => 'Active', 'rejected' => 'Rejected', 'all' => 'All'];

    #[Url(as: 'status')]
    public string $filter = 'pending';

    public ?int $rejectingId = null;

    public string $reason = '';

    /** Runs on every request (including Livewire updates), not only the first page load. */
    public function boot(): void
    {
        abort_unless(Gate::allows('admin'), 403);
    }

    public function updatedFilter(): void
    {
        if (! array_key_exists($this->filter, self::FILTERS)) {
            $this->filter = 'pending';
        }
        $this->resetPage();
    }

    public function with(): array
    {
        $filter = array_key_exists($this->filter, self::FILTERS) ? $this->filter : 'pending';

        $cars = Car::query()
            ->with(['coverImage', 'seller'])
            ->when($filter !== 'all', fn ($q) => $q->where('status', $filter))
            ->when($filter === 'pending', fn ($q) => $q->orderBy('submitted_at'), fn ($q) => $q->latest('updated_at'))
            ->paginate(20);

        $counts = Car::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return [
            'cars' => $cars,
            'counts' => $counts,
            'filters' => self::FILTERS,
            'rejecting' => $this->rejectingId ? Car::find($this->rejectingId) : null,
        ];
    }

    public function approve(int $id): void
    {
        $car = Car::findOrFail($id);
        Gate::authorize('approve', $car);

        if (! in_array($car->status, [CarStatus::Pending, CarStatus::Rejected], true)) {
            return;
        }

        // Only verified sellers' cars can go live (e.g. not after the seller's verification was revoked).
        if (! $car->seller?->isVerifiedSeller()) {
            session()->flash('error', "Can't approve {$car->title}: the seller is not verified. Approve them on Admin › Sellers first.");

            return;
        }

        $car->status = CarStatus::Active;
        $car->approved_at = now();
        $car->approved_by = auth()->id();
        $car->rejection_reason = null;
        $car->save();

        $car->seller?->notify(new ListingReviewed($car, true));
        ProcessCarAlerts::dispatch($car)->onQueue('alerts');
        \App\Support\AdminLog::flash('listing.approved', $car, "Approved: {$car->title} is now live.");
    }

    public function startReject(int $id): void
    {
        $this->rejectingId = Car::findOrFail($id)->id;
        $this->reason = '';
        $this->resetValidation();
        $this->modal('reject-listing')->show();
    }

    public function reject(): void
    {
        $car = Car::findOrFail($this->rejectingId);
        Gate::authorize('approve', $car);

        $this->validate(['reason' => ['required', 'string', 'min:5', 'max:500']], [
            'reason.required' => 'Tell the seller why, so they can fix it.',
        ]);

        if (! in_array($car->status, [CarStatus::Pending, CarStatus::Active, CarStatus::Reserved], true)) {
            return;
        }

        $car->status = CarStatus::Rejected;
        $car->rejection_reason = trim($this->reason);
        $car->save();

        $car->seller?->notify(new ListingReviewed($car, false, $car->rejection_reason));

        $this->reset('rejectingId', 'reason');
        $this->modal('reject-listing')->close();
        \App\Support\AdminLog::flash('listing.rejected', $car, "Rejected: {$car->title}. The seller can see your reason.", ['reason' => $car->rejection_reason]);
    }
}; ?>

<div class="mx-auto w-full max-w-6xl space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <flux:heading size="xl" level="1">Listings</flux:heading>
            <flux:subheading>Approve new and changed listings, or reject them with a reason the seller can act on.</flux:subheading>
        </div>
    </div>

    @if (session('status'))
        <flux:callout variant="success" icon="check-circle" :heading="session('status')" data-test="admin-flash" />
    @endif
    @if (session('error'))
        <flux:callout variant="danger" icon="exclamation-triangle" :heading="session('error')" role="alert" data-test="admin-error" />
    @endif

    <div class="flex flex-wrap gap-2" role="tablist" aria-label="Filter listings">
        @foreach ($filters as $value => $label)
            @php($n = $value === 'all' ? $counts->sum() : (int) ($counts[$value] ?? 0))
            <button type="button" role="tab" wire:click="$set('filter', '{{ $value }}')" aria-selected="{{ $filter === $value ? 'true' : 'false' }}"
                    class="inline-flex items-center gap-2 rounded-full border px-4 py-1.5 text-sm font-medium transition {{ $filter === $value ? 'border-brand-600 bg-brand-600 text-white' : 'border-zinc-200 text-zinc-700 hover:bg-zinc-100 dark:border-zinc-700 dark:text-zinc-300 dark:hover:bg-zinc-800' }}">
                {{ $label }} <span class="rounded-full px-1.5 text-xs {{ $filter === $value ? 'bg-white/20' : 'bg-zinc-100 dark:bg-zinc-800' }}">{{ $n }}</span>
            </button>
        @endforeach
    </div>

    @if ($cars->isEmpty())
        <p class="rounded-2xl border border-dashed border-zinc-300 p-10 text-center text-sm text-zinc-500 dark:border-zinc-700" data-test="queue-empty">Nothing here. {{ $filter === 'pending' ? 'The review queue is clear.' : '' }}</p>
    @else
        <ul class="space-y-3" data-test="admin-listings">
            @foreach ($cars as $car)
                <li wire:key="admin-car-{{ $car->id }}" class="flex flex-col gap-4 rounded-2xl border border-zinc-200 bg-white p-3 lg:flex-row lg:items-center dark:border-zinc-700 dark:bg-zinc-900">
                    <div class="aspect-[3/2] w-full shrink-0 overflow-hidden rounded-xl bg-zinc-100 lg:w-40 dark:bg-zinc-800">
                        @if ($car->coverThumbUrl())
                            <img src="{{ $car->coverThumbUrl() }}" alt="" class="size-full object-cover" loading="lazy">
                        @endif
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('cars.show', $car) }}" target="_blank" class="font-display font-semibold text-zinc-900 hover:text-brand-700 hover:underline dark:text-white" data-test="preview-link">{{ $car->title }}</a>
                            <flux:badge size="sm" :color="$car->status->color()">{{ $car->status->label() }}</flux:badge>
                        </div>
                        <p class="mt-0.5 text-sm"><x-naira :kobo="$car->price" class="font-semibold text-brand-700 dark:text-brand-400" /> <span class="text-zinc-500">· {{ $car->city }}, {{ $car->state }}</span></p>
                        <p class="mt-1 flex flex-wrap items-center gap-x-2 text-xs text-zinc-500">
                            <span>{{ $car->seller?->name }}</span>
                            @if ($car->seller?->isVerifiedSeller())
                                <span class="inline-flex items-center gap-0.5 font-medium text-brand-700 dark:text-brand-400"><flux:icon.check-badge variant="micro" class="size-3.5" /> Verified</span>
                            @endif
                            <span>· {{ $car->submitted_at ? 'Submitted '.$car->submitted_at->diffForHumans() : 'Created '.$car->created_at->diffForHumans() }}</span>
                        </p>
                        @if ($car->rejection_reason)
                            <p class="mt-1 text-xs text-red-700 dark:text-red-400">Reason: {{ $car->rejection_reason }}</p>
                        @endif
                    </div>
                    <div class="flex shrink-0 flex-wrap gap-2">
                        <flux:button size="sm" variant="ghost" icon="eye" href="{{ route('cars.show', $car) }}" target="_blank">Preview</flux:button>
                        @if (in_array($car->status, [\App\Enums\CarStatus::Pending, \App\Enums\CarStatus::Rejected], true))
                            <flux:button size="sm" variant="primary" icon="check" wire:click="approve({{ $car->id }})" data-test="approve-{{ $car->id }}">Approve</flux:button>
                        @endif
                        @if (in_array($car->status, [\App\Enums\CarStatus::Pending, \App\Enums\CarStatus::Active, \App\Enums\CarStatus::Reserved], true))
                            <flux:button size="sm" variant="danger" icon="x-mark" wire:click="startReject({{ $car->id }})" data-test="reject-{{ $car->id }}">{{ $car->status === \App\Enums\CarStatus::Pending ? 'Reject' : 'Take down' }}</flux:button>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>

        {{ $cars->links() }}
    @endif

    <flux:modal name="reject-listing" class="w-full max-w-md">
        <form wire:submit="reject" class="space-y-5">
            <div>
                <flux:heading size="lg">Reject listing</flux:heading>
                <flux:subheading>{{ $rejecting?->title }}. The seller sees this reason and can fix the listing and resubmit.</flux:subheading>
            </div>
            <flux:textarea wire:model="reason" label="Reason" rows="3" placeholder="e.g. Photos don't show the car clearly. Please add front, back and interior photos." />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Cancel</flux:button></flux:modal.close>
                <flux:button type="submit" variant="danger">Reject</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
