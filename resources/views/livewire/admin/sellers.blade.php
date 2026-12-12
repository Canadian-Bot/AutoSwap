<?php

use App\Enums\CarStatus;
use App\Models\SellerApplication;
use App\Models\User;
use App\Notifications\SellerApplicationReviewed;
use App\Notifications\SellerVerificationRevoked;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

/** Admin: review seller applications (approve sets users.verified_at) and manage verified sellers. */
new #[Layout('components.layouts.admin')] #[Title('Sellers')] class extends Component {
    public const REVOKED_REASON = 'Seller verification was revoked. Contact support.';

    public ?int $rejectingId = null;
    public ?int $kycReviewingId = null;
    public string $note = '';
    public string $kycAction = ''; // approve | reject | resubmit

    /** Runs on every request (including Livewire updates), not only the first page load. */
    public function boot(): void
    {
        abort_unless(Gate::allows('admin'), 403);
    }

    public function with(): array
    {
        return [
            'applications' => SellerApplication::query()->pending()->with('user')->oldest()->get(),
            'recent' => SellerApplication::query()->where('status', '!=', SellerApplication::PENDING)
                ->with(['user', 'reviewer'])->latest('reviewed_at')->limit(10)->get(),
            'sellers' => User::query()->verifiedSellers()
                ->withCount(['cars as live_count' => fn ($q) => $q->publiclyVisible()])
                ->orderByDesc('verified_at')->get(),
            'rejecting' => $this->rejectingId ? SellerApplication::with('user')->find($this->rejectingId) : null,
            'kycReviewing' => $this->kycReviewingId ? SellerApplication::with('user')->find($this->kycReviewingId) : null,
        ];
    }

    public function approve(int $id): void
    {
        $application = SellerApplication::with('user')->findOrFail($id);

        if (! $application->isPending()) {
            return;
        }

        DB::transaction(function () use ($application) {
            $application->status = SellerApplication::APPROVED;
            $application->reviewed_by = auth()->id();
            $application->reviewed_at = now();
            $application->admin_note = null;
            $application->save();

            // verified_at isn't mass assignable: set it explicitly.
            $application->user->forceFill(['verified_at' => now()])->save();
        });

        $application->user->notify(new SellerApplicationReviewed($application));
        \App\Support\AdminLog::flash('seller.approved', $application->user, "{$application->user->name} is now a verified seller.");
    }

    public function startReject(int $id): void
    {
        $this->rejectingId = SellerApplication::pending()->findOrFail($id)->id;
        $this->note = '';
        $this->resetValidation();
        $this->modal('reject-seller')->show();
    }

    public function reject(): void
    {
        $this->validate(['note' => ['required', 'string', 'min:5', 'max:500']], [
            'note.required' => 'Tell the applicant why, so they can fix it and apply again.',
        ]);

        $application = SellerApplication::with('user')->findOrFail($this->rejectingId);

        if (! $application->isPending()) {
            return;
        }

        $application->status = SellerApplication::REJECTED;
        $application->admin_note = trim($this->note);
        $application->reviewed_by = auth()->id();
        $application->reviewed_at = now();
        $application->save();

        $application->user->notify(new SellerApplicationReviewed($application));

        $this->reset('rejectingId', 'note');
        $this->modal('reject-seller')->close();
        \App\Support\AdminLog::flash('seller.rejected', $application->user, "Application from {$application->user->name} rejected.", ['note' => $application->admin_note]);
    }

    public function startKycReview(int $id): void
    {
        $this->kycReviewingId = SellerApplication::findOrFail($id)->id;
        $this->kycAction = '';
        $this->note = '';
        $this->resetValidation();
        $this->modal('kyc-review')->show();
    }

    public function submitKycReview(): void
    {
        $this->validate([
            'kycAction' => ['required', 'in:approve,reject,resubmit'],
            'note' => ['required_if:kycAction,reject,resubmit', 'string', 'min:5', 'max:500'],
        ], [
            'kycAction.required' => 'Choose an action.',
            'note.required_if' => 'Tell the applicant why, so they can fix it.',
        ]);

        $application = SellerApplication::with('user')->findOrFail($this->kycReviewingId);

        if (! $application->isPending()) {
            return;
        }

        DB::transaction(function () use ($application) {
            $application->kyc_status = match ($this->kycAction) {
                'approve' => SellerApplication::KYC_VERIFIED,
                'reject' => SellerApplication::KYC_REJECTED,
                'resubmit' => SellerApplication::KYC_RESUBMIT,
            };
            $application->kyc_admin_note = trim($this->note);
            $application->kyc_reviewed_by = auth()->id();
            $application->kyc_reviewed_at = now();
            $application->save();

            // If KYC is approved and application is approved, the seller gets verified
            if ($application->kyc_status === SellerApplication::KYC_VERIFIED
                && $application->status === SellerApplication::APPROVED) {
                $application->user->forceFill(['verified_at' => now()])->save();
            }
        });

        $application->user->notify(new SellerApplicationReviewed($application));

        $this->reset('kycReviewingId', 'kycAction', 'note');
        $this->modal('kyc-review')->close();
        \App\Support\AdminLog::flash('seller.kyc_reviewed', $application->user, "KYC review completed for {$application->user->name}.", ['kyc_status' => $application->kyc_status]);
    }

    public function revoke(int $userId): void
    {
        $user = User::verifiedSellers()->findOrFail($userId);

        // Remove the badge and take down everything buyers can see or that is waiting to go live.
        $takenDown = DB::transaction(function () use ($user) {
            $user->forceFill(['verified_at' => null])->save();

            return $user->cars()
                ->whereIn('status', [CarStatus::Active, CarStatus::Reserved, CarStatus::Pending])
                ->update([
                    'status' => CarStatus::Rejected->value,
                    'rejection_reason' => self::REVOKED_REASON,
                    'updated_at' => now(),
                ]);
        });

        $user->notify(new SellerVerificationRevoked($takenDown));
        \App\Support\AdminLog::flash('seller.revoked', $user, "Verification removed from {$user->name}. {$takenDown} ".\Illuminate\Support\Str::plural('listing', $takenDown).' taken down.');
    }
}; ?>

<div class="mx-auto w-full max-w-6xl space-y-8">
    <div>
        <flux:heading size="xl" level="1">Sellers</flux:heading>
        <flux:subheading>Approve people who want to sell. Only verified sellers can create listings.</flux:subheading>
    </div>

    @if (session('status'))
        <flux:callout variant="success" icon="check-circle" :heading="session('status')" data-test="admin-flash" />
    @endif

    <section aria-labelledby="pending-apps">
        <flux:heading size="lg" id="pending-apps" class="mb-3">Pending applications <span class="ml-1 text-sm font-normal text-zinc-500">{{ $applications->count() }}</span></flux:heading>

        @if ($applications->isEmpty())
            <p class="rounded-2xl border border-dashed border-zinc-300 p-8 text-center text-sm text-zinc-500 dark:border-zinc-700" data-test="no-applications">No applications waiting.</p>
        @else
            <ul class="grid gap-4 md:grid-cols-2" data-test="applications">
                @foreach ($applications as $app)
                    <li wire:key="app-{{ $app->id }}" class="flex flex-col rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="truncate font-display font-semibold text-zinc-900 dark:text-white">{{ $app->user->name }}</p>
                                <p class="truncate text-sm text-zinc-500">{{ $app->user->email }}</p>
                            </div>
                            <flux:badge size="sm" color="sky">{{ $app->typeLabel() }}</flux:badge>
                        </div>
                        <dl class="mt-4 grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 text-sm">
                            @if ($app->business_name)
                                <dt class="text-zinc-500">Business</dt><dd class="font-medium">{{ $app->business_name }}</dd>
                            @endif
                            <dt class="text-zinc-500">Phone</dt><dd class="font-medium">{{ $app->phone }}</dd>
                            <dt class="text-zinc-500">WhatsApp</dt><dd class="font-medium">{{ $app->whatsapp ?: '—' }}</dd>
                            <dt class="text-zinc-500">Location</dt><dd class="font-medium">{{ $app->city }}, {{ $app->state }}</dd>
                            <dt class="text-zinc-500">Account age</dt><dd class="font-medium" data-test="account-age">{{ $app->user->created_at->diffForHumans(null, true) }} (joined {{ $app->user->created_at->format('j M Y') }})</dd>
                            <dt class="text-zinc-500">Applied</dt><dd class="font-medium">{{ $app->created_at->diffForHumans() }}</dd>
                        </dl>
                        @if ($app->about)
                            <p class="mt-3 rounded-xl bg-zinc-50 p-3 text-sm text-zinc-700 dark:bg-zinc-800/60 dark:text-zinc-300">{{ $app->about }}</p>
                        @endif
                        {{-- KYC Documents --}}
                        @if ($app->hasKycDocuments())
                            <div class="mt-4 p-4 rounded-xl bg-amber-50 border border-amber-200 dark:bg-amber-900/20 dark:border-amber-800">
                                <p class="font-medium text-amber-900 dark:text-amber-200 mb-2">KYC Documents uploaded:</p>
                                <div class="flex flex-wrap gap-2">
                                    @foreach ($app->getKycDocumentUrls() as $type => $url)
                                        <a href="{{ $url }}" target="_blank" class="text-sm text-amber-700 dark:text-amber-300 underline hover:text-amber-900 dark:hover:text-amber-100">
                                            {{ ucfirst(str_replace('_', ' ', $type)) }}
                                        </a>
                                    @endforeach
                                </div>
                                <flux:button size="sm" variant="outline" icon="identification" wire:click="startKycReview({{ $app->id }})" class="mt-2">Review KYC</flux:button>
                            </div>
                        @endif
                        <div class="mt-4 flex gap-2 border-t border-zinc-100 pt-4 dark:border-zinc-800">
                            <flux:button size="sm" variant="primary" icon="check" wire:click="approve({{ $app->id }})" data-test="approve-app-{{ $app->id }}">Approve</flux:button>
                            <flux:button size="sm" variant="danger" icon="x-mark" wire:click="startReject({{ $app->id }})" data-test="reject-app-{{ $app->id }}">Reject</flux:button>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    <section aria-labelledby="verified-sellers">
        <flux:heading size="lg" id="verified-sellers" class="mb-3">Verified sellers <span class="ml-1 text-sm font-normal text-zinc-500">{{ $sellers->count() }}</span></flux:heading>
        <div class="overflow-x-auto rounded-2xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
            <table class="w-full min-w-[36rem] text-left text-sm">
                <thead class="border-b border-zinc-200 text-xs text-zinc-500 uppercase dark:border-zinc-700">
                    <tr><th class="px-4 py-3 font-medium">Seller</th><th class="px-4 py-3 font-medium">Verified</th><th class="px-4 py-3 font-medium">Live listings</th><th class="px-4 py-3"><span class="sr-only">Actions</span></th></tr>
                </thead>
                <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                    @foreach ($sellers as $seller)
                        <tr wire:key="seller-{{ $seller->id }}">
                            <td class="px-4 py-3"><span class="font-medium text-zinc-900 dark:text-white">{{ $seller->name }}</span><br><span class="text-xs text-zinc-500">{{ $seller->email }}</span></td>
                            <td class="px-4 py-3 text-zinc-600 dark:text-zinc-400">{{ $seller->verified_at->format('j M Y') }}</td>
                            <td class="px-4 py-3">{{ $seller->live_count }}</td>
                            <td class="px-4 py-3 text-right">
                                <flux:button size="sm" variant="ghost" icon="no-symbol" wire:click="revoke({{ $seller->id }})" wire:confirm="Remove {{ $seller->name }}'s verified badge? Their live and pending listings will be taken down." data-test="revoke-{{ $seller->id }}">Revoke</flux:button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    @if ($recent->isNotEmpty())
        <section aria-labelledby="recent-decisions">
            <flux:heading size="lg" id="recent-decisions" class="mb-3">Recent decisions</flux:heading>
            <ul class="divide-y divide-zinc-100 rounded-2xl border border-zinc-200 bg-white text-sm dark:divide-zinc-800 dark:border-zinc-700 dark:bg-zinc-900">
                @foreach ($recent as $app)
                    <li class="flex flex-wrap items-center gap-2 px-4 py-3">
                        <span class="font-medium">{{ $app->user?->name }}</span>
                        <flux:badge size="sm" :color="$app->status === 'approved' ? 'green' : 'red'">{{ ucfirst($app->status) }}</flux:badge>
                        <span class="text-zinc-500">{{ $app->reviewed_at?->diffForHumans() }}{{ $app->reviewer ? ' by '.$app->reviewer->name : '' }}</span>
                        @if ($app->admin_note)
                            <span class="w-full text-xs text-zinc-500">“{{ $app->admin_note }}”</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <flux:modal name="reject-seller" class="w-full max-w-md">
        <form wire:submit="reject" class="space-y-5">
            <div>
                <flux:heading size="lg">Reject application</flux:heading>
                <flux:subheading>{{ $rejecting?->user?->name }} will see this note and can apply again.</flux:subheading>
            </div>
            <flux:textarea wire:model="note" label="Note to the applicant" rows="3" placeholder="e.g. We couldn't reach you on the phone number given. Please check it and apply again." />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Cancel</flux:button></flux:modal.close>
                <flux:button type="submit" variant="danger">Reject</flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal name="kyc-review" class="w-full max-w-lg">
        <form wire:submit="submitKycReview" class="space-y-5">
            <div>
                <flux:heading size="lg">Review KYC documents</flux:heading>
                <flux:subheading>{{ $kycReviewing?->user?->name }}'s identity verification.</flux:subheading>
            </div>

            @if ($kycReviewing && $kycReviewing->hasKycDocuments())
                <div class="space-y-4">
                    @foreach ($kycReviewing->getKycDocumentUrls() as $type => $url)
                        <div class="flex items-center gap-4 p-3 rounded-xl bg-zinc-50 dark:bg-zinc-800/50">
                            <div class="w-16 h-16 shrink-0 rounded-lg bg-zinc-100 dark:bg-zinc-800 overflow-hidden">
                                <img src="{{ $url }}" alt="{{ $type }}" class="w-full h-full object-cover">
                            </div>
                            <div>
                                <p class="font-medium text-zinc-900 dark:text-white">{{ ucfirst(str_replace('_', ' ', $type)) }}</p>
                                <a href="{{ $url }}" target="_blank" class="text-sm text-brand-600 hover:underline">View full size</a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-zinc-600 dark:text-zinc-400">No KYC documents uploaded.</p>
            @endif

            <div class="space-y-2">
                <flux:radio.group wire:model="kycAction" label="Action" variant="cards" class="grid gap-3">
                    <flux:radio value="approve" label="Approve" description="Documents are valid. Seller will be verified if application is also approved." />
                    <flux:radio value="reject" label="Reject" description="Documents are invalid. Seller will be notified with your note." />
                    <flux:radio value="resubmit" label="Require Resubmit" description="Documents need changes. Seller will be asked to upload new ones." />
                </flux:radio.group>

                <flux:textarea wire:model="note" label="Note to the applicant" rows="3" placeholder="Explain your decision..." />
                @error('note')
                    <p class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Cancel</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Submit Review</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
