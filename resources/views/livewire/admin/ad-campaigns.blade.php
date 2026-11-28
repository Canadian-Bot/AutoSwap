<?php

use App\Models\AdCampaign;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Volt\Component;
use Livewire\WithPagination;

/** Admin: review paid ad campaigns (approve → live, reject with a reason) and pause/resume running ones. */
new #[Layout('components.layouts.admin')] #[Title('Ad campaigns')] class extends Component {
    use WithPagination;

    public const FILTERS = ['pending' => 'Pending', 'active' => 'Active', 'paused' => 'Paused', 'rejected' => 'Rejected', 'all' => 'All'];

    #[Url(as: 'status')]
    public string $filter = 'pending';

    public ?int $rejectingId = null;

    public string $reason = '';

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

        return [
            'campaigns' => AdCampaign::query()
                ->with('user')
                ->when($filter !== 'all', fn ($q) => $q->where('status', $filter))
                ->when($filter === 'pending', fn ($q) => $q->oldest('updated_at'), fn ($q) => $q->latest('updated_at'))
                ->paginate(20),
            'counts' => AdCampaign::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'filters' => self::FILTERS,
            'rejecting' => $this->rejectingId ? AdCampaign::find($this->rejectingId) : null,
        ];
    }

    public function approve(int $id): void
    {
        $campaign = AdCampaign::findOrFail($id);

        if ($campaign->status !== AdCampaign::STATUS_PENDING) {
            return;
        }

        if (! $campaign->paid_at) {
            session()->flash('error', "Can't approve \"{$campaign->title}\": it hasn't been paid for yet.");

            return;
        }

        $campaign->forceFill([
            'status' => AdCampaign::STATUS_ACTIVE,
            'approved_by' => auth()->id(),
            'approved_at' => now(),
            'rejection_reason' => null,
        ])->save();

        \App\Support\AdminLog::flash('ad.approved', $campaign, "Approved: \"{$campaign->title}\" is now live.");
    }

    public function startReject(int $id): void
    {
        $this->rejectingId = AdCampaign::findOrFail($id)->id;
        $this->reason = '';
        $this->resetValidation();
        $this->modal('reject-campaign')->show();
    }

    public function reject(): void
    {
        $this->validate(['reason' => ['required', 'string', 'min:5', 'max:500']], [
            'reason.required' => 'Tell the advertiser why, so they can fix the campaign.',
        ]);

        $campaign = AdCampaign::findOrFail($this->rejectingId);

        if (! in_array($campaign->status, [AdCampaign::STATUS_PENDING, AdCampaign::STATUS_ACTIVE, AdCampaign::STATUS_PAUSED], true)) {
            return;
        }

        $campaign->forceFill(['status' => AdCampaign::STATUS_REJECTED, 'rejection_reason' => trim($this->reason)])->save();

        $this->reset('rejectingId', 'reason');
        $this->modal('reject-campaign')->close();
        \App\Support\AdminLog::flash('ad.rejected', $campaign, "Rejected: \"{$campaign->title}\". The advertiser can see your reason.", ['reason' => $campaign->rejection_reason]);
    }

    public function pause(int $id): void
    {
        $campaign = AdCampaign::findOrFail($id);

        if ($campaign->status === AdCampaign::STATUS_ACTIVE) {
            $campaign->update(['status' => AdCampaign::STATUS_PAUSED]);
            \App\Support\AdminLog::flash('ad.paused', $campaign, "Paused: \"{$campaign->title}\".");
        }
    }

    public function resume(int $id): void
    {
        $campaign = AdCampaign::findOrFail($id);

        if ($campaign->status === AdCampaign::STATUS_PAUSED) {
            $campaign->update(['status' => AdCampaign::STATUS_ACTIVE]);
            \App\Support\AdminLog::flash('ad.resumed', $campaign, "Resumed: \"{$campaign->title}\".");
        }
    }
}; ?>

<div class="mx-auto w-full max-w-6xl space-y-6">
    <div>
        <flux:heading size="xl" level="1">Ad campaigns</flux:heading>
        <flux:subheading>Approve paid campaigns to put them live, or reject them with a reason the advertiser can act on.</flux:subheading>
    </div>

    @if (session('status'))
        <flux:callout variant="success" icon="check-circle" :heading="session('status')" data-test="admin-flash" />
    @endif
    @if (session('error'))
        <flux:callout variant="danger" icon="exclamation-triangle" :heading="session('error')" role="alert" data-test="admin-error" />
    @endif

    <div class="flex flex-wrap gap-2" role="tablist" aria-label="Filter campaigns">
        @foreach ($filters as $value => $label)
            @php($n = $value === 'all' ? $counts->sum() : (int) ($counts[$value] ?? 0))
            <button type="button" role="tab" wire:click="$set('filter', '{{ $value }}')" aria-selected="{{ $filter === $value ? 'true' : 'false' }}"
                    class="inline-flex items-center gap-2 rounded-full border px-4 py-1.5 text-sm font-medium transition {{ $filter === $value ? 'border-brand-600 bg-brand-600 text-white' : 'border-zinc-200 text-zinc-700 hover:bg-zinc-100 dark:border-zinc-700 dark:text-zinc-300 dark:hover:bg-zinc-800' }}">
                {{ $label }} <span class="rounded-full px-1.5 text-xs {{ $filter === $value ? 'bg-white/20' : 'bg-zinc-100 dark:bg-zinc-800' }}">{{ $n }}</span>
            </button>
        @endforeach
    </div>

    @if ($campaigns->isEmpty())
        <p class="rounded-2xl border border-dashed border-zinc-300 p-10 text-center text-sm text-zinc-500 dark:border-zinc-700" data-test="campaigns-empty">No campaigns here.</p>
    @else
        <ul class="space-y-3" data-test="admin-campaigns">
            @foreach ($campaigns as $campaign)
                <li wire:key="campaign-{{ $campaign->id }}" class="flex flex-col gap-4 rounded-2xl border border-zinc-200 bg-white p-3 lg:flex-row lg:items-center dark:border-zinc-700 dark:bg-zinc-900">
                    <div class="aspect-[3/2] w-full shrink-0 overflow-hidden rounded-xl bg-zinc-100 lg:w-40 dark:bg-zinc-800">
                        @if ($campaign->getImageUrl())
                            <img src="{{ $campaign->getImageUrl() }}" alt="" class="size-full object-cover" loading="lazy">
                        @else
                            <div class="flex size-full items-center justify-center text-xs text-zinc-400">No image</div>
                        @endif
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-display font-semibold text-zinc-900 dark:text-white">{{ $campaign->title }}</span>
                            <flux:badge size="sm" :color="$campaign->statusColor()">{{ $campaign->statusLabel() }}</flux:badge>
                            @if ($campaign->paid_at)
                                <flux:badge size="sm" color="emerald" variant="outline">Paid</flux:badge>
                            @else
                                <flux:badge size="sm" color="red" variant="outline" data-test="unpaid-{{ $campaign->id }}">Unpaid</flux:badge>
                            @endif
                        </div>
                        <p class="mt-0.5 text-sm text-zinc-600 dark:text-zinc-400">
                            {{ $campaign->placementLabel() }} · ₦{{ number_format((float) $campaign->budget) }} budget · ₦{{ number_format((float) $campaign->spent) }} spent
                        </p>
                        <p class="mt-1 text-xs text-zinc-500">
                            {{ $campaign->user?->name }} ·
                            {{ $campaign->starts_at?->format('j M') ?? '—' }} – {{ $campaign->ends_at?->format('j M Y') ?? '—' }} ·
                            {{ number_format($campaign->impressions) }} views · {{ number_format($campaign->clicks) }} clicks ({{ $campaign->ctr() }}% CTR)
                        </p>
                        @if ($campaign->target_url)
                            <a href="{{ $campaign->target_url }}" target="_blank" rel="noopener noreferrer nofollow" class="mt-1 block truncate text-xs text-brand-700 hover:underline dark:text-brand-400">{{ $campaign->target_url }}</a>
                        @endif
                        @if ($campaign->rejection_reason)
                            <p class="mt-1 text-xs text-red-700 dark:text-red-400">Reason: {{ $campaign->rejection_reason }}</p>
                        @endif
                    </div>
                    <div class="flex shrink-0 flex-wrap gap-2">
                        @if ($campaign->status === \App\Models\AdCampaign::STATUS_PENDING)
                            <flux:button size="sm" variant="primary" icon="check" wire:click="approve({{ $campaign->id }})" data-test="approve-{{ $campaign->id }}">Approve</flux:button>
                        @endif
                        @if ($campaign->status === \App\Models\AdCampaign::STATUS_ACTIVE)
                            <flux:button size="sm" icon="pause" wire:click="pause({{ $campaign->id }})" data-test="pause-{{ $campaign->id }}">Pause</flux:button>
                        @endif
                        @if ($campaign->status === \App\Models\AdCampaign::STATUS_PAUSED)
                            <flux:button size="sm" icon="play" wire:click="resume({{ $campaign->id }})" data-test="resume-{{ $campaign->id }}">Resume</flux:button>
                        @endif
                        @if (in_array($campaign->status, [\App\Models\AdCampaign::STATUS_PENDING, \App\Models\AdCampaign::STATUS_ACTIVE, \App\Models\AdCampaign::STATUS_PAUSED], true))
                            <flux:button size="sm" variant="danger" icon="x-mark" wire:click="startReject({{ $campaign->id }})" data-test="reject-{{ $campaign->id }}">{{ $campaign->status === \App\Models\AdCampaign::STATUS_PENDING ? 'Reject' : 'Take down' }}</flux:button>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>

        {{ $campaigns->links() }}
    @endif

    <flux:modal name="reject-campaign" class="w-full max-w-md">
        <form wire:submit="reject" class="space-y-5">
            <div>
                <flux:heading size="lg">Reject campaign</flux:heading>
                <flux:subheading>{{ $rejecting?->title }}. The advertiser sees this reason.</flux:subheading>
            </div>
            <flux:textarea wire:model="reason" label="Reason" rows="3" placeholder="e.g. The image contains a phone number. Please use the target link instead." />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Cancel</flux:button></flux:modal.close>
                <flux:button type="submit" variant="danger">Reject</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
