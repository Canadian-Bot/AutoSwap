<?php

use App\Models\Offer;
use App\Models\Report;
use App\Models\User;
use App\Services\UserModeration;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Volt\Component;
use Livewire\WithPagination;

/** Admin: find any account, see what they've done on AutoSwap, and suspend or restore them. */
new #[Layout('components.layouts.admin')] #[Title('Users')] class extends Component {
    use WithPagination;

    public const FILTERS = ['all' => 'All', 'sellers' => 'Verified sellers', 'reported' => 'Reported', 'suspended' => 'Suspended', 'admins' => 'Admins'];

    #[Url(as: 'q')] public string $search = '';
    #[Url] public string $filter = 'all';

    #[Locked] public ?int $viewingId = null;
    #[Locked] public ?int $suspendingId = null;
    public string $reason = '';

    public function boot(): void
    {
        abort_unless(Gate::allows('admin'), 403);
    }

    public function updated(): void
    {
        $this->filter = array_key_exists($this->filter, self::FILTERS) ? $this->filter : 'all';
        $this->resetPage();
    }

    public function with(): array
    {
        $search = trim($this->search);

        $users = User::query()
            ->select('users.*')
            ->selectSub(fn ($q) => $q->from('users as u2')->selectRaw('count(*)')
                ->whereColumn('u2.phone', 'users.phone')->whereColumn('u2.id', '!=', 'users.id'), 'shared_phone_count')
            ->withCount([
                'cars',
                'cars as live_count' => fn ($q) => $q->publiclyVisible(),
                'reportsAgainst as open_reports_count' => fn ($q) => $q->open(),
            ])
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%")))
            ->when($this->filter === 'sellers', fn ($q) => $q->verifiedSellers())
            ->when($this->filter === 'suspended', fn ($q) => $q->whereNotNull('suspended_at'))
            ->when($this->filter === 'admins', fn ($q) => $q->where(fn ($w) => $w->where('is_admin', true)->orWhereIn('role', [User::ROLE_ADMIN, User::ROLE_SUPER_ADMIN])))
            ->when($this->filter === 'reported', fn ($q) => $q->where(fn ($w) => $w
                ->whereHas('reportsAgainst', fn ($r) => $r->open())
                ->orWhereHas('cars', fn ($c) => $c->whereHas('reports', fn ($r) => $r->open()))))
            ->latest('id')
            ->paginate(25);

        return [
            'users' => $users,
            'filters' => self::FILTERS,
            'viewing' => $this->viewingId ? $this->detail($this->viewingId) : null,
            'suspending' => $this->suspendingId ? User::find($this->suspendingId) : null,
        ];
    }

    /** Everything an admin needs to judge an account, loaded only when the detail panel is open. */
    private function detail(int $id): ?array
    {
        $user = User::find($id);
        if (! $user) {
            return null;
        }

        return [
            'user' => $user,
            'cars' => $user->cars()->latest('id')->limit(10)->get(),
            'payments' => $user->payments()->latest('id')->limit(5)->get(),
            'offers_made' => Offer::query()->where('buyer_id', $user->id)->count(),
            'application' => $user->latestSellerApplication(),
            'reports' => Report::query()->with('reporter')
                ->where(fn ($q) => $q->where(fn ($w) => $w->where('reportable_type', User::class)->where('reportable_id', $user->id))
                    ->orWhere(fn ($w) => $w->where('reportable_type', \App\Models\Car::class)->whereIn('reportable_id', $user->cars()->select('id'))))
                ->latest('id')->limit(5)->get(),
            'same_phone' => $user->phone
                ? User::query()->where('phone', $user->phone)->whereKeyNot($user->id)->limit(5)->get(['id', 'name', 'email'])
                : collect(),
        ];
    }

    public function showUser(int $id): void
    {
        $this->viewingId = User::findOrFail($id)->id;
        $this->modal('user-detail')->show();
    }

    public function startSuspend(int $id): void
    {
        $this->suspendingId = User::findOrFail($id)->id;
        $this->reason = '';
        $this->resetValidation();
        $this->modal('user-detail')->close();
        $this->modal('suspend-user')->show();
    }

    public function suspend(UserModeration $moderation): void
    {
        $this->validate(['reason' => ['required', 'string', 'min:5', 'max:500']], [
            'reason.required' => 'Write down why, for the record.',
        ]);

        $user = User::findOrFail($this->suspendingId);

        try {
            $takenDown = $moderation->suspend($user, $this->reason, auth()->user());
        } catch (InvalidArgumentException $e) {
            $this->addError('reason', $e->getMessage());

            return;
        }

        $this->reset('suspendingId', 'reason');
        $this->modal('suspend-user')->close();
        \App\Support\AdminLog::flash('user.suspended', $user, "{$user->name} is suspended. {$takenDown} ".str('listing')->plural($takenDown).' taken down.');
    }

    public function unsuspend(int $id, UserModeration $moderation): void
    {
        $user = User::findOrFail($id);
        $moderation->unsuspend($user);
        \App\Support\AdminLog::flash('user.unsuspended', $user, "{$user->name} can log in again. Their taken-down listings stay rejected until they resubmit them.");
    }
}; ?>

<div class="mx-auto w-full max-w-6xl space-y-6">
    <div>
        <flux:heading size="xl" level="1">Users</flux:heading>
        <flux:subheading>Find any account, see their activity, and suspend accounts that break the rules.</flux:subheading>
    </div>

    @if (session('status'))
        <flux:callout variant="success" icon="check-circle" :heading="session('status')" data-test="admin-flash" />
    @endif

    <div class="flex flex-col gap-3 sm:flex-row">
        <div class="sm:w-80"><flux:input wire:model.live.debounce.400ms="search" icon="magnifying-glass" placeholder="Name, email or phone" aria-label="Search users" /></div>
        <div class="flex flex-wrap gap-2" role="tablist" aria-label="Filter users">
            @foreach ($filters as $value => $label)
                <button type="button" role="tab" wire:click="$set('filter', '{{ $value }}')" aria-selected="{{ $filter === $value ? 'true' : 'false' }}"
                        class="rounded-full border px-4 py-1.5 text-sm font-medium transition {{ $filter === $value ? 'border-brand-600 bg-brand-600 text-white' : 'border-zinc-200 text-zinc-700 hover:bg-zinc-100 dark:border-zinc-700 dark:text-zinc-300 dark:hover:bg-zinc-800' }}">{{ $label }}</button>
            @endforeach
        </div>
    </div>

    @if ($users->isEmpty())
        <p class="rounded-2xl border border-dashed border-zinc-300 p-10 text-center text-sm text-zinc-500 dark:border-zinc-700" data-test="users-empty">No users match.</p>
    @else
        <div class="overflow-x-auto rounded-2xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
            <table class="w-full min-w-[44rem] text-left text-sm" data-test="users-table">
                <thead class="border-b border-zinc-200 text-xs text-zinc-500 uppercase dark:border-zinc-700">
                    <tr>
                        <th class="px-4 py-3 font-medium">User</th>
                        <th class="px-4 py-3 font-medium">Role</th>
                        <th class="px-4 py-3 font-medium">Listings</th>
                        <th class="px-4 py-3 font-medium">Joined</th>
                        <th class="px-4 py-3"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                    @foreach ($users as $u)
                        <tr wire:key="user-{{ $u->id }}" data-test="user-{{ $u->id }}" class="{{ $u->isSuspended() ? 'bg-red-50/50 dark:bg-red-950/20' : '' }}">
                            <td class="px-4 py-3">
                                <span class="font-medium text-zinc-900 dark:text-white">{{ $u->name }}</span>
                                <span class="block text-xs text-zinc-500">{{ $u->email }}{{ $u->phone ? ' · '.$u->phone : '' }}</span>
                                <span class="mt-1 flex flex-wrap gap-1">
                                    @if ($u->isSuspended())
                                        <flux:badge size="sm" color="red" data-test="suspended-{{ $u->id }}">Suspended</flux:badge>
                                    @endif
                                    @if ($u->open_reports_count)
                                        <flux:badge size="sm" color="amber">{{ $u->open_reports_count }} open {{ str('report')->plural($u->open_reports_count) }}</flux:badge>
                                    @endif
                                    @if ($u->shared_phone_count)
                                        <flux:badge size="sm" color="orange" data-test="shared-phone-{{ $u->id }}" title="Other accounts use the same phone number">Phone shared with {{ $u->shared_phone_count }} other {{ str('account')->plural($u->shared_phone_count) }}</flux:badge>
                                    @endif
                                </span>
                            </td>
                            <td class="px-4 py-3"><flux:badge size="sm" color="zinc">{{ $u->roleLabel() }}</flux:badge></td>
                            <td class="px-4 py-3 text-zinc-600 dark:text-zinc-400">{{ $u->live_count }} live / {{ $u->cars_count }}</td>
                            <td class="px-4 py-3 whitespace-nowrap text-zinc-600 dark:text-zinc-400">{{ $u->created_at->format('j M Y') }}</td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <flux:button size="sm" variant="ghost" icon="eye" wire:click="showUser({{ $u->id }})" data-test="view-{{ $u->id }}">View</flux:button>
                                @if ($u->isSuspended())
                                    <flux:button size="sm" icon="arrow-uturn-left" wire:click="unsuspend({{ $u->id }})" wire:confirm="Let {{ $u->name }} log in again?" data-test="unsuspend-{{ $u->id }}">Unsuspend</flux:button>
                                @elseif (! $u->isAdmin() && $u->id !== auth()->id())
                                    <flux:button size="sm" variant="ghost" icon="no-symbol" class="!text-red-600 dark:!text-red-400" wire:click="startSuspend({{ $u->id }})" data-test="suspend-{{ $u->id }}">Suspend</flux:button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $users->links() }}
    @endif

    {{-- Detail panel --}}
    <flux:modal name="user-detail" class="w-full max-w-2xl" data-test="user-detail">
        @if ($viewing)
            @php $vu = $viewing['user']; @endphp
            <div class="space-y-6">
                <div>
                    <flux:heading size="lg">{{ $vu->name }}</flux:heading>
                    <flux:subheading>{{ $vu->email }}{{ $vu->phone ? ' · '.$vu->phone : '' }} · {{ $vu->roleLabel() }} · joined {{ $vu->created_at->format('j M Y') }}</flux:subheading>
                    @if ($vu->isSuspended())
                        <p class="mt-2 rounded-lg bg-red-50 p-3 text-sm text-red-800 dark:bg-red-950/40 dark:text-red-300">Suspended {{ $vu->suspended_at->diffForHumans() }}: {{ $vu->suspension_reason }}</p>
                    @endif
                    @if ($viewing['same_phone']->isNotEmpty())
                        <p class="mt-2 rounded-lg bg-orange-50 p-3 text-sm text-orange-800 dark:bg-orange-950/40 dark:text-orange-300">Same phone number as: {{ $viewing['same_phone']->map(fn ($o) => $o->name.' ('.$o->email.')')->join(', ') }}</p>
                    @endif
                </div>

                <dl class="grid grid-cols-3 gap-3 text-center text-sm">
                    <div class="rounded-xl bg-zinc-50 p-3 dark:bg-zinc-800"><dt class="text-zinc-500">Listings</dt><dd class="font-display text-xl font-bold">{{ $viewing['cars']->count() }}</dd></div>
                    <div class="rounded-xl bg-zinc-50 p-3 dark:bg-zinc-800"><dt class="text-zinc-500">Offers made</dt><dd class="font-display text-xl font-bold">{{ $viewing['offers_made'] }}</dd></div>
                    <div class="rounded-xl bg-zinc-50 p-3 dark:bg-zinc-800"><dt class="text-zinc-500">Seller application</dt><dd class="font-semibold">{{ $viewing['application'] ? ucfirst($viewing['application']->status) : 'None' }}</dd></div>
                </dl>

                <section>
                    <h3 class="mb-2 text-sm font-semibold">Latest listings</h3>
                    @forelse ($viewing['cars'] as $c)
                        <p class="flex items-center justify-between gap-2 border-b border-zinc-100 py-1.5 text-sm last:border-0 dark:border-zinc-800">
                            <a href="{{ route('cars.show', $c) }}" target="_blank" class="truncate text-brand-700 hover:underline dark:text-brand-400">{{ $c->title }}</a>
                            <flux:badge size="sm" :color="$c->status->color()">{{ $c->status->label() }}</flux:badge>
                        </p>
                    @empty
                        <p class="text-sm text-zinc-500">No listings.</p>
                    @endforelse
                </section>

                <section>
                    <h3 class="mb-2 text-sm font-semibold">Latest payments</h3>
                    @forelse ($viewing['payments'] as $p)
                        <p class="flex justify-between border-b border-zinc-100 py-1.5 text-sm last:border-0 dark:border-zinc-800">
                            <span>{{ \App\Support\PaymentLedger::typeLabel($p->type) }} · <span class="font-mono text-xs">{{ $p->paystack_reference }}</span></span>
                            <span>₦{{ number_format($p->amount / 100) }} · {{ $p->status }}</span>
                        </p>
                    @empty
                        <p class="text-sm text-zinc-500">No payments.</p>
                    @endforelse
                </section>

                <section>
                    <h3 class="mb-2 text-sm font-semibold">Reports about them or their listings</h3>
                    @forelse ($viewing['reports'] as $r)
                        <p class="border-b border-zinc-100 py-1.5 text-sm last:border-0 dark:border-zinc-800">
                            <flux:badge size="sm" :color="$r->status === 'open' ? 'amber' : 'zinc'">{{ ucfirst($r->status) }}</flux:badge>
                            {{ $r->reasonLabel() }} · by {{ $r->reporter?->name }} · {{ $r->created_at->diffForHumans() }}
                        </p>
                    @empty
                        <p class="text-sm text-zinc-500">No reports.</p>
                    @endforelse
                </section>

                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Close</flux:button></flux:modal.close>
                    @if (! $vu->isSuspended() && ! $vu->isAdmin() && $vu->id !== auth()->id())
                        <flux:button variant="danger" icon="no-symbol" wire:click="startSuspend({{ $vu->id }})">Suspend</flux:button>
                    @endif
                </div>
            </div>
        @endif
    </flux:modal>

    {{-- Suspend --}}
    <flux:modal name="suspend-user" class="w-full max-w-md">
        <form wire:submit="suspend" class="space-y-5">
            <div>
                <flux:heading size="lg">Suspend {{ $suspending?->name }}</flux:heading>
                <flux:subheading>They'll be signed out and can't log in. Their live and pending listings are taken down.</flux:subheading>
            </div>
            <flux:textarea wire:model="reason" label="Reason (kept on record)" rows="3" placeholder="e.g. Asked buyers to pay a deposit by bank transfer outside AutoSwap." />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Cancel</flux:button></flux:modal.close>
                <flux:button type="submit" variant="danger">Suspend</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
