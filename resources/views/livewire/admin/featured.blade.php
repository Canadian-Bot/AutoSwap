<?php

use App\Models\Car;
use App\Models\Payment;
use App\Notifications\FeaturedReviewed;
use App\Support\AdminLog;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

/** Admin: approve paid featured requests (30 days start then), decline with a reason, and manage featured cars. */
new #[Layout('components.layouts.admin')] #[Title('Featured listings')] class extends Component {
    public const DAYS = 30;

    #[Locked] public ?int $rejectingId = null;
    public string $reason = '';

    public function boot(): void
    {
        abort_unless(Gate::allows('admin'), 403);
    }

    public function with(): array
    {
        $pending = Car::query()->with(['seller', 'coverImage'])->where('featured_status', 'pending')->oldest('featured_paid_at')->get();

        return [
            'pending' => $pending,
            'payments' => Payment::query()->where('type', 'featured')->successful()
                ->whereIn('car_id', $pending->pluck('id'))->latest('paid_at')->get()->keyBy('car_id'),
            'live' => Car::query()->with('seller')->currentlyFeatured()->orderBy('featured_until')->get(),
            'rejecting' => $this->rejectingId ? Car::find($this->rejectingId) : null,
        ];
    }

    public function approve(int $id): void
    {
        $car = Car::findOrFail($id);
        if (! $car->isFeaturePending()) {
            return;
        }

        $car->forceFill(['featured' => true, 'featured_until' => now()->addDays(self::DAYS), 'featured_status' => 'approved'])->save();
        $car->seller?->notify(new FeaturedReviewed($car, true));

        AdminLog::flash('featured.approved', $car, "Featured: {$car->title} until {$car->featured_until->format('j M Y')}.");
    }

    public function startReject(int $id): void
    {
        $this->rejectingId = Car::where('featured_status', 'pending')->findOrFail($id)->id;
        $this->reason = '';
        $this->resetValidation();
        $this->modal('reject-featured')->show();
    }

    public function reject(): void
    {
        $this->validate(['reason' => ['required', 'string', 'min:5', 'max:500']], [
            'reason.required' => 'Tell the seller why. They will see this.',
        ]);

        $car = Car::findOrFail($this->rejectingId);
        if (! $car->isFeaturePending()) {
            return;
        }

        $car->forceFill(['featured_status' => 'rejected', 'featured_rejection_reason' => trim($this->reason)])->save();
        $car->seller?->notify(new FeaturedReviewed($car, false, $car->featured_rejection_reason));

        $payment = Payment::query()->where('type', 'featured')->successful()->where('car_id', $car->id)->latest('paid_at')->first();
        $refund = $payment ? ' Refund ₦'.number_format($payment->amount / 100).' for '.$payment->paystack_reference.' on the Paystack dashboard.' : '';

        $this->reset('rejectingId', 'reason');
        $this->modal('reject-featured')->close();
        AdminLog::flash('featured.rejected', $car, "Declined featured request for {$car->title}.{$refund}", ['reason' => $car->featured_rejection_reason, 'reference' => $payment?->paystack_reference]);
    }

    public function extend(int $id, int $days = 7): void
    {
        $car = Car::query()->currentlyFeatured()->findOrFail($id);
        $days = max(1, min(90, $days));
        $car->forceFill(['featured_until' => $car->featured_until->addDays($days)])->save();

        AdminLog::flash('featured.extended', $car, "Extended {$car->title} by {$days} days (now until {$car->featured_until->format('j M Y')}).");
    }

    public function end(int $id): void
    {
        $car = Car::query()->currentlyFeatured()->findOrFail($id);
        $car->forceFill(['featured' => false, 'featured_until' => now()])->save();

        AdminLog::flash('featured.ended', $car, "Ended featured placement for {$car->title}.");
    }
}; ?>

<div class="mx-auto w-full max-w-6xl space-y-8">
    <div>
        <flux:heading size="xl" level="1">Featured listings</flux:heading>
        <flux:subheading>Sellers pay to appear at the top of AutoSwap. Approve to start their 30 days, or decline and refund.</flux:subheading>
    </div>

    @if (session('status'))
        <flux:callout variant="success" icon="check-circle" :heading="session('status')" data-test="admin-flash" />
    @endif

    <section aria-labelledby="pending-featured">
        <flux:heading size="lg" id="pending-featured" class="mb-3">Waiting for approval <span class="ml-1 text-sm font-normal text-zinc-500">{{ $pending->count() }}</span></flux:heading>

        @if ($pending->isEmpty())
            <p class="rounded-2xl border border-dashed border-zinc-300 p-8 text-center text-sm text-zinc-500 dark:border-zinc-700" data-test="featured-queue-empty">No requests waiting.</p>
        @else
            <ul class="space-y-3" data-test="featured-queue">
                @foreach ($pending as $car)
                    @php $payment = $payments[$car->id] ?? null; @endphp
                    <li wire:key="pending-{{ $car->id }}" class="flex flex-col gap-4 rounded-2xl border border-zinc-200 bg-white p-3 lg:flex-row lg:items-center dark:border-zinc-700 dark:bg-zinc-900">
                        <div class="aspect-[3/2] w-full shrink-0 overflow-hidden rounded-xl bg-zinc-100 lg:w-36 dark:bg-zinc-800">
                            @if ($car->coverThumbUrl())
                                <img src="{{ $car->coverThumbUrl() }}" alt="" class="size-full object-cover" loading="lazy">
                            @endif
                        </div>
                        <div class="min-w-0 flex-1">
                            <a href="{{ route('cars.show', $car) }}" target="_blank" class="font-display font-semibold text-zinc-900 hover:underline dark:text-white">{{ $car->title }}</a>
                            <p class="mt-0.5 text-sm text-zinc-600 dark:text-zinc-400">{{ $car->seller?->name }} · <flux:badge size="sm" :color="$car->status->color()">{{ $car->status->label() }}</flux:badge></p>
                            <p class="mt-1 text-xs text-zinc-500">
                                Paid {{ $car->featured_paid_at?->diffForHumans() }}
                                @if ($payment) · ₦{{ number_format($payment->amount / 100) }} · <span class="font-mono">{{ $payment->paystack_reference }}</span> @endif
                            </p>
                        </div>
                        <div class="flex shrink-0 gap-2">
                            <flux:button size="sm" variant="primary" icon="check" wire:click="approve({{ $car->id }})" data-test="approve-featured-{{ $car->id }}">Approve</flux:button>
                            <flux:button size="sm" variant="danger" icon="x-mark" wire:click="startReject({{ $car->id }})" data-test="reject-featured-{{ $car->id }}">Decline</flux:button>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    <section aria-labelledby="live-featured">
        <flux:heading size="lg" id="live-featured" class="mb-3">Featured now <span class="ml-1 text-sm font-normal text-zinc-500">{{ $live->count() }}</span></flux:heading>
        @if ($live->isEmpty())
            <p class="rounded-2xl border border-dashed border-zinc-300 p-8 text-center text-sm text-zinc-500 dark:border-zinc-700">No cars are featured right now.</p>
        @else
            <div class="overflow-x-auto rounded-2xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
                <table class="w-full min-w-[36rem] text-left text-sm" data-test="featured-live">
                    <thead class="border-b border-zinc-200 text-xs text-zinc-500 uppercase dark:border-zinc-700">
                        <tr><th class="px-4 py-3 font-medium">Car</th><th class="px-4 py-3 font-medium">Seller</th><th class="px-4 py-3 font-medium">Until</th><th class="px-4 py-3"><span class="sr-only">Actions</span></th></tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                        @foreach ($live as $car)
                            <tr wire:key="live-{{ $car->id }}">
                                <td class="px-4 py-3"><a href="{{ route('cars.show', $car) }}" target="_blank" class="font-medium text-brand-700 hover:underline dark:text-brand-400">{{ $car->title }}</a></td>
                                <td class="px-4 py-3 text-zinc-600 dark:text-zinc-400">{{ $car->seller?->name }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $car->featured_until->format('j M Y') }} <span class="text-xs text-zinc-500">({{ $car->featuredDaysRemaining() }} days)</span></td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <flux:button size="sm" variant="ghost" icon="plus" wire:click="extend({{ $car->id }}, 7)" data-test="extend-{{ $car->id }}">7 days</flux:button>
                                    <flux:button size="sm" variant="ghost" icon="stop" class="!text-red-600" wire:click="end({{ $car->id }})" wire:confirm="End the featured placement for {{ $car->title }} now?" data-test="end-{{ $car->id }}">End</flux:button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <flux:modal name="reject-featured" class="w-full max-w-md">
        <form wire:submit="reject" class="space-y-5">
            <div>
                <flux:heading size="lg">Decline featured request</flux:heading>
                <flux:subheading>{{ $rejecting?->title }}. The seller sees your reason. Refund the payment on the Paystack dashboard; the reference is shown after you decline.</flux:subheading>
            </div>
            <flux:textarea wire:model="reason" label="Reason" rows="3" placeholder="e.g. The cover photo doesn't show the car clearly. Update it and request again." />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Cancel</flux:button></flux:modal.close>
                <flux:button type="submit" variant="danger">Decline</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
