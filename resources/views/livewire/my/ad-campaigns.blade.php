<?php

use App\Models\AdCampaign;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;
use Livewire\WithPagination;

/** My Ad Campaigns: create, manage, and track ad campaigns. */
new #[Layout('layouts.app')] #[Title('My Ad Campaigns')] class extends Component {
    use WithPagination;

    public const PER_PAGE = 10;

    public string $search = '';
    public ?int $editingId = null;
    public string $title = '';
    public string $description = '';
    public string $target_url = '';
    public string $placement = AdCampaign::PLACEMENT_BROWSE_TOP;
    public string $budget = '';
    public string $daily_budget = '';
    public ?string $starts_at = null;
    public ?string $ends_at = null;
    public array $targeting = [];
    public ?int $deletingId = null;
    public bool $agree = false;

    public function boot(): void
    {
        $this->starts_at = now()->format('Y-m-d');
        $this->ends_at = now()->addDays(30)->format('Y-m-d');
    }

    public function with(): array
    {
        return [
            'campaigns' => auth()->user()->adCampaigns()
                ->when($this->search, fn ($q) => $q->where('title', 'like', "%{$this->search}%"))
                ->orderByDesc('created_at')
                ->paginate(self::PER_PAGE),
        ];
    }

    public function startCreate(): void
    {
        $this->reset(['editingId', 'title', 'description', 'target_url', 'budget', 'daily_budget', 'starts_at', 'ends_at', 'targeting', 'agree']);
        $this->placement = AdCampaign::PLACEMENT_BROWSE_TOP;
        $this->starts_at = now()->format('Y-m-d');
        $this->ends_at = now()->addDays(30)->format('Y-m-d');
        $this->resetValidation();
        $this->modal('campaign-form')->show();
    }

    public function startEdit(int $id): void
    {
        $campaign = auth()->user()->adCampaigns()->findOrFail($id);
        abort_unless($campaign->status === AdCampaign::STATUS_DRAFT, 403, 'Only draft campaigns can be edited.');

        $this->editingId = $campaign->id;
        $this->title = $campaign->title;
        $this->description = $campaign->description ?? '';
        $this->target_url = $campaign->target_url ?? '';
        $this->placement = $campaign->placement;
        $this->budget = (string) $campaign->budget;
        $this->daily_budget = (string) $campaign->daily_budget;
        $this->starts_at = $campaign->starts_at?->format('Y-m-d');
        $this->ends_at = $campaign->ends_at?->format('Y-m-d');
        $this->targeting = $campaign->targeting ?? [];
        $this->agree = false;
        $this->resetValidation();
        $this->modal('campaign-form')->show();
    }

    public function save(): void
    {
        $this->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'target_url' => ['nullable', 'url', 'max:2048'],
            'placement' => ['required', 'in:' . implode(',', [
                AdCampaign::PLACEMENT_HOME_HERO,
                AdCampaign::PLACEMENT_HOME_SIDEBAR,
                AdCampaign::PLACEMENT_BROWSE_TOP,
                AdCampaign::PLACEMENT_BROWSE_SIDEBAR,
                AdCampaign::PLACEMENT_SEARCH_RESULTS,
                AdCampaign::PLACEMENT_CAR_DETAIL,
            ])],
            'budget' => ['required', 'numeric', 'min:100'],
            'daily_budget' => ['nullable', 'numeric', 'min:0'],
            'starts_at' => ['required', 'date', 'after_or_equal:today'],
            'ends_at' => ['required', 'date', 'after_or_equal:starts_at'],
            'targeting' => ['nullable', 'array'],
        ]);

        $data = [
            'title' => $this->title,
            'description' => $this->description,
            'target_url' => $this->target_url,
            'placement' => $this->placement,
            'budget' => (float) $this->budget,
            'daily_budget' => $this->daily_budget ? (float) $this->daily_budget : 0,
            'starts_at' => $this->starts_at,
            'ends_at' => $this->ends_at,
            'targeting' => $this->targeting,
        ];

        if ($this->editingId) {
            $campaign = auth()->user()->adCampaigns()->findOrFail($this->editingId);
            $campaign->update($data);
            session()->flash('status', 'Campaign updated.');
        } else {
            $campaign = auth()->user()->adCampaigns()->create($data);
            session()->flash('status', 'Campaign created. You can now fund it to submit for review.');
        }

        $this->reset('editingId', 'title', 'description', 'target_url', 'placement', 'budget', 'daily_budget', 'starts_at', 'ends_at', 'targeting', 'agree');
        $this->modal('campaign-form')->close();
    }

    public function startDelete(int $id): void
    {
        $campaign = auth()->user()->adCampaigns()->findOrFail($id);
        abort_unless($campaign->status === AdCampaign::STATUS_DRAFT, 403, 'Only draft campaigns can be deleted.');

        $this->deletingId = $campaign->id;
        $this->modal('campaign-delete')->show();
    }

    public function delete(): void
    {
        $campaign = auth()->user()->adCampaigns()->findOrFail($this->deletingId);
        $campaign->delete();

        $this->reset('deletingId');
        $this->modal('campaign-delete')->close();
        session()->flash('status', 'Campaign deleted.');
    }

    public function submitForReview(int $id): void
    {
        $campaign = auth()->user()->adCampaigns()->findOrFail($id);
        abort_unless($campaign->status === AdCampaign::STATUS_DRAFT, 403);

        $campaign->validateRequiredFields();

        $campaign->update(['status' => AdCampaign::STATUS_PENDING]);
        session()->flash('status', 'Campaign submitted for review.');
    }

    public function pauseCampaign(int $id): void
    {
        $campaign = auth()->user()->adCampaigns()->findOrFail($id);
        abort_unless($campaign->status === AdCampaign::STATUS_ACTIVE, 403);

        $campaign->update(['status' => AdCampaign::STATUS_PAUSED]);
        session()->flash('status', 'Campaign paused.');
    }

    public function resumeCampaign(int $id): void
    {
        $campaign = auth()->user()->adCampaigns()->findOrFail($id);
        abort_unless($campaign->status === AdCampaign::STATUS_PAUSED, 403);

        $campaign->update(['status' => AdCampaign::STATUS_ACTIVE]);
        session()->flash('status', 'Campaign resumed.');
    }

    public function openPaymentModal(int $id): void
    {
        $campaign = auth()->user()->adCampaigns()->findOrFail($id);
        abort_unless($campaign->status === AdCampaign::STATUS_DRAFT, 403);

        $this->editingId = $campaign->id;
        $this->agree = false;
        $this->resetValidation();
        $this->modal('campaign-payment')->show();
    }
}; ?>

<div class="mx-auto w-full max-w-6xl space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <flux:heading size="xl" level="1" class="font-display">My Ad Campaigns</flux:heading>
            <flux:subheading>Create and manage paid ad campaigns to promote your listings or business.</flux:subheading>
        </div>
        <flux:button icon="plus" wire:click="startCreate">Create Campaign</flux:button>
    </div>

    @if (session('status'))
        <flux:callout variant="success" icon="check-circle" heading="{{ session('status') }}" data-test="ad-campaign-flash" />
    @endif
    @if (session('error'))
        <flux:callout variant="danger" icon="exclamation-triangle" heading="{{ session('error') }}" />
    @endif

    <div class="rounded-2xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
        <div class="border-b border-zinc-200 px-5 py-4 dark:border-zinc-800">
            <flux:input wire:model.live.debounce.300ms="search" placeholder="Search by title" icon="magnifying-glass" clearable />
        </div>

        @if ($campaigns->isEmpty())
            <p class="px-5 py-12 text-center text-sm text-zinc-500 dark:text-zinc-400">No campaigns yet. Create your first ad campaign to get started.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[50rem] text-left text-sm">
                    <thead class="border-b border-zinc-200 text-xs text-zinc-500 uppercase dark:border-zinc-700">
                        <tr>
                            <th class="px-4 py-3 font-medium">Campaign</th>
                            <th class="px-4 py-3 font-medium">Placement</th>
                            <th class="px-4 py-3 font-medium">Budget</th>
                            <th class="px-4 py-3 font-medium">Spent</th>
                            <th class="px-4 py-3 font-medium">Status</th>
                            <th class="px-4 py-3 font-medium">Performance</th>
                            <th class="px-4 py-3 font-medium">Dates</th>
                            <th class="px-4 py-3"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                        @foreach ($campaigns as $campaign)
                            <tr wire:key="campaign-{{ $campaign->id }}">
                                <td class="px-4 py-3">
                                    <span class="font-medium text-zinc-900 dark:text-white">{{ $campaign->title }}</span>
                                    @if ($campaign->description)
                                        <br><span class="text-xs text-zinc-500 truncate block max-w-xs">{{ $campaign->description }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-zinc-600 dark:text-zinc-400">{{ $campaign->placementLabel() }}</td>
                                <td class="px-4 py-3 font-medium"><x-naira :kobo="$campaign->budget * 100" /></td>
                                <td class="px-4 py-3"><x-naira :kobo="$campaign->spent * 100" class="text-zinc-600 dark:text-zinc-400" /></td>
                                <td class="px-4 py-3">
                                    <flux:badge size="sm" :color="$campaign->statusColor()">{{ $campaign->statusLabel() }}</flux:badge>
                                </td>
                                <td class="px-4 py-3 text-sm text-zinc-600 dark:text-zinc-400">
                                    <div>{{ $campaign->impressions }} impressions</div>
                                    <div>{{ $campaign->clicks }} clicks ({{ $campaign->ctr() }}% CTR)</div>
                                </td>
                                <td class="px-4 py-3 text-zinc-600 dark:text-zinc-400">
                                    {{ $campaign->starts_at?->format('j M Y') }} – {{ $campaign->ends_at?->format('j M Y') }}
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        @if ($campaign->status === AdCampaign::STATUS_DRAFT)
                                            <flux:button size="sm" variant="ghost" icon="pencil" wire:click="startEdit({{ $campaign->id }})" data-test="edit-campaign-{{ $campaign->id }}">Edit</flux:button>
                                            <flux:button size="sm" variant="ghost" icon="credit-card" wire:click="openPaymentModal({{ $campaign->id }})" data-test="pay-campaign-{{ $campaign->id }}">Fund</flux:button>
                                            <flux:button size="sm" variant="ghost" color="red" icon="trash" wire:click="startDelete({{ $campaign->id }})" data-test="delete-campaign-{{ $campaign->id }}">Delete</flux:button>
                                        @elseif ($campaign->status === AdCampaign::STATUS_PENDING)
                                            <span class="text-xs text-zinc-500">Under review</span>
                                        @elseif ($campaign->status === AdCampaign::STATUS_ACTIVE)
                                            <flux:button size="sm" variant="ghost" icon="pause" wire:click="pauseCampaign({{ $campaign->id }})" data-test="pause-campaign-{{ $campaign->id }}">Pause</flux:button>
                                        @elseif ($campaign->status === AdCampaign::STATUS_PAUSED)
                                            <flux:button size="sm" variant="ghost" icon="play" wire:click="resumeCampaign({{ $campaign->id }})" data-test="resume-campaign-{{ $campaign->id }}">Resume</flux:button>
                                        @elseif ($campaign->status === AdCampaign::STATUS_REJECTED)
                                            <span class="text-xs text-red-600 dark:text-red-400">Rejected</span>
                                            @if ($campaign->rejection_reason)
                                                <flux:tooltip side="top" class="w-72"><span class="text-xs text-zinc-500 underline cursor-help" data-test="rejection-tooltip">{{ $campaign->rejection_reason }}</span></flux:tooltip>
                                            @endif
                                        @else
                                            <span class="text-xs text-zinc-500">{{ $campaign->statusLabel() }}</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-zinc-200 px-5 py-4 dark:border-zinc-800">
                {{ $campaigns->links() }}
            </div>
        @endif
    </div>

    {{-- Campaign Form Modal --}}
    <flux:modal name="campaign-form" class="w-full max-w-2xl">
        <form wire:submit="save" class="space-y-5">
            <div>
                <flux:heading size="lg">{{ $editingId ? 'Edit Campaign' : 'Create Campaign' }}</flux:heading>
                <flux:subheading>{{ $editingId ? 'Update your campaign details.' : 'Create a new ad campaign. Fill in the details and then fund it to submit for review.' }}</flux:subheading>
            </div>

            <flux:input wire:model="title" label="Campaign Title" placeholder="Summer Car Sale" required autocomplete="off" />

            <flux:textarea wire:model="description" label="Description" placeholder="Describe what this campaign promotes..." rows="3" maxlength="1000" />

            <flux:input wire:model="target_url" type="url" label="Target URL (optional)" placeholder="https://autoswap.com/cars/..." autocomplete="url" />

            <flux:select wire:model="placement" label="Ad Placement" required>
                <flux:select.option value="{{ \App\Models\AdCampaign::PLACEMENT_HOME_HERO }}">Home Hero Banner (Premium)</flux:select.option>
                <flux:select.option value="{{ \App\Models\AdCampaign::PLACEMENT_HOME_SIDEBAR }}">Home Sidebar</flux:select.option>
                <flux:select.option value="{{ \App\Models\AdCampaign::PLACEMENT_BROWSE_TOP }}">Browse Top Banner</flux:select.option>
                <flux:select.option value="{{ \App\Models\AdCampaign::PLACEMENT_BROWSE_SIDEBAR }}">Browse Sidebar</flux:select.option>
                <flux:select.option value="{{ \App\Models\AdCampaign::PLACEMENT_SEARCH_RESULTS }}">Search Results</flux:select.option>
                <flux:select.option value="{{ \App\Models\AdCampaign::PLACEMENT_CAR_DETAIL }}">Car Detail Page</flux:select.option>
            </flux:select>

            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input wire:model="budget" type="number" step="100" label="Total Budget (₦)" placeholder="50000" required min="100" />
                <flux:input wire:model="daily_budget" type="number" step="100" label="Daily Budget Cap (₦, optional)" placeholder="5000" min="0" />
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input wire:model="starts_at" type="date" label="Start Date" required />
                <flux:input wire:model="ends_at" type="date" label="End Date" required />
            </div>

            <div>
                <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300">Targeting (optional)</label>
                <div class="mt-2 grid gap-3 sm:grid-cols-2">
                    <flux:input wire:model="targeting.make" label="Make" placeholder="Toyota" />
                    <flux:input wire:model="targeting.model" label="Model" placeholder="Camry" />
                    <flux:input wire:model="targeting.city" label="City" placeholder="Lagos" />
                    <flux:input wire:model="targeting.state" label="State" placeholder="Lagos" />
                    <flux:input wire:model="targeting.min_price" type="number" step="10000" label="Min Price (₦)" placeholder="1000000" />
                    <flux:input wire:model="targeting.max_price" type="number" step="10000" label="Max Price (₦)" placeholder="10000000" />
                </div>
                <p class="mt-2 text-xs text-zinc-500">Leave blank to target all users. Targeting helps show your ads to the most relevant audience.</p>
            </div>

            <div class="flex justify-end gap-2 border-t border-zinc-100 pt-4 dark:border-zinc-800">
                <flux:modal.close><flux:button variant="ghost">Cancel</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">{{ $editingId ? 'Update' : 'Create' }}</flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- Payment Modal --}}
    <flux:modal name="campaign-payment" class="w-full max-w-md">
        <form wire:submit="confirmPayment" class="space-y-5">
            <div>
                <flux:heading size="lg">Fund Campaign</flux:heading>
                <flux:subheading>Pay the campaign budget via Paystack to submit for review.</flux:subheading>
            </div>

            @php
                $campaign = $editingId ? \App\Models\AdCampaign::findOrFail($editingId) : null;
            @endphp

            <p class="text-sm text-zinc-600 dark:text-zinc-400">
                Campaign: <strong>{{ $campaign?->title }}</strong><br>
                Budget: <x-naira :kobo="$campaign?->budget * 100" class="font-semibold text-brand-700 dark:text-brand-400" />
            </p>

            <flux:checkbox wire:model="agree" label="I understand this payment is non-refundable once the campaign is approved and goes live." />

            <div class="flex justify-end gap-2 pt-2">
                <flux:modal.close><flux:button variant="ghost">Cancel</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary" icon="credit-card" :disabled="!$agree">Pay & Submit for Review</flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- Delete Modal --}}
    <flux:modal name="campaign-delete" class="w-full max-w-md">
        <form wire:submit="delete" class="space-y-5">
            <div>
                <flux:heading size="lg">Delete Campaign</flux:heading>
                <flux:subheading>Are you sure you want to delete this draft campaign? This action cannot be undone.</flux:subheading>
            </div>

            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Cancel</flux:button></flux:modal.close>
                <flux:button type="submit" variant="danger">Delete</flux:button>
            </div>
        </form>
    </flux:modal>
</div>