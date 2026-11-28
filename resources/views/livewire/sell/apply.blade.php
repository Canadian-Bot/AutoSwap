<?php

use App\Models\SellerApplication;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;
use Livewire\WithFileUploads;

/**
 * /sell: verified sellers go straight to the listing form; everyone else applies to become a seller here.
 * A pending application shows its status; a rejected one shows the admin's note and can be sent again.
 */
new #[Layout('layouts.app')] #[Title('Sell your car')] class extends Component {
    use WithFileUploads;

    /** Nigerian mobile: 080…, 081…, 070…, 090…, 091… (11 digits) or +234 followed by the last 10. */
    public const PHONE_REGEX = '/^(?:0|\+234)[789][01]\d{8}$/';

    /** Hours a rejected applicant waits before applying again. */
    public const COOLDOWN_HOURS = 24;

    public string $phone = '';
    public string $whatsapp = '';
    public bool $whatsappSame = true;
    public string $seller_type = 'individual';
    public string $business_name = '';
    public string $state = '';
    public string $city = '';
    public string $about = '';
    public bool $agree = false;

    // KYC document uploads
    public $id_card = null;
    public $selfie = null;
    public $proof_of_address = null;

    public function mount()
    {
        $user = auth()->user();

        if ($user->isVerifiedSeller()) {
            return $this->redirectRoute('sell.create', navigate: true);
        }

        $last = $user->getLatestSellerApplication();

        $this->phone = (string) ($last->phone ?? $user->phone ?? '');
        $this->whatsapp = (string) ($last->whatsapp ?? $user->whatsapp ?? '');
        $this->whatsappSame = $this->whatsapp === '' || $this->whatsapp === $this->phone;
        if ($last) {
            $this->seller_type = $last->seller_type;
            $this->business_name = (string) $last->business_name;
            $this->state = $last->state;
            $this->city = $last->city;
            $this->about = (string) $last->about;
        }
    }

    public function with(): array
    {
        $application = auth()->user()->getLatestSellerApplication();

        return [
            'application' => $application,
            'reapplyAt' => $reapplyAt = self::reapplyAt($application),
            'cooldownMessage' => $reapplyAt ? self::cooldownMessage($reapplyAt) : null,
            'states' => config('autoswap.states'),
            'cities' => \App\Support\CarCatalog::cities()[$this->state] ?? [],
            'types' => SellerApplication::TYPES,
        ];
    }

    public function submit(): void
    {
        $user = auth()->user();
        abort_unless($user, 403);

        if ($user->isVerifiedSeller()) {
            $this->redirectRoute('sell.create', navigate: true);

            return;
        }

        $this->phone = self::normalisePhone($this->phone);
        $this->whatsapp = $this->whatsappSame ? $this->phone : self::normalisePhone($this->whatsapp);

        $data = $this->validate([
            'phone' => ['required', 'string', 'regex:'.self::PHONE_REGEX],
            'whatsapp' => ['nullable', 'string', 'regex:'.self::PHONE_REGEX],
            'seller_type' => ['required', Rule::in(array_keys(SellerApplication::TYPES))],
            'business_name' => ['nullable', 'required_if:seller_type,dealer', 'string', 'max:100'],
            'state' => ['required', Rule::in(config('autoswap.states'))],
            'city' => ['required', 'string', 'max:60'],
            'about' => ['nullable', 'string', 'max:500'],
            'agree' => ['accepted'],
            // KYC documents (required for dealer, optional for individual)
            'id_card' => ['nullable', 'file', 'image', 'max:5120', 'mimes:jpeg,png,jpg,webp'],
            'selfie' => ['nullable', 'file', 'image', 'max:5120', 'mimes:jpeg,png,jpg,webp'],
            'proof_of_address' => ['nullable', 'file', 'max:5120', 'mimes:jpeg,png,jpg,webp,pdf'],
        ], [
            'phone.regex' => 'Enter a Nigerian mobile number, e.g. 0803 123 4567 or +234 803 123 4567.',
            'whatsapp.regex' => 'Enter a Nigerian mobile number, e.g. 0803 123 4567 or +234 803 123 4567.',
            'business_name.required_if' => 'Enter your business name.',
            'agree.accepted' => 'Please agree to the listing rules.',
            'id_card.image' => 'ID card must be an image (JPEG, PNG, WebP).',
            'id_card.max' => 'ID card must be less than 5MB.',
            'selfie.image' => 'Selfie must be an image (JPEG, PNG, WebP).',
            'selfie.max' => 'Selfie must be less than 5MB.',
            'proof_of_address.max' => 'Proof of address must be less than 5MB.',
        ]);

        $data = collect($data)->except('agree')
            ->map(fn ($v) => is_string($v) ? (trim($v) === '' ? null : trim($v)) : $v)
            ->all();
        if ($data['seller_type'] !== 'dealer') {
            $data['business_name'] = null;
        }

        // Handle file uploads
        $kycPaths = [];
        foreach (['id_card', 'selfie', 'proof_of_address'] as $field) {
            if ($this->$field) {
                $kycPaths[$field . '_path'] = $this->$field->store('seller-kyc', 'public');
            }
        }

        try {
            DB::transaction(function () use ($user, $data, $kycPaths) {
                // Lock the user row so two simultaneous submits are serialised, then re-check inside the lock.
                User::query()->whereKey($user->id)->lockForUpdate()->first();

                $last = $user->sellerApplications()->latest('id')->first();
                \Illuminate\Support\Facades\Log::debug('SellApply submit: last application', [
                    'last_id' => $last?->id,
                    'last_status' => $last?->status,
                    'last_created_at' => $last?->created_at?->toIso8601String(),
                    'last_is_pending' => $last?->isPending(),
                    'reapply_at' => self::reapplyAt($last)?->toIso8601String(),
                    'now' => now()->toIso8601String(),
                    'backtrace' => (new \Exception())->getTraceAsString(),
                ]);
                \Illuminate\Support\Facades\Log::debug('SellApply submit: before isPending check', [
                    'last_status' => $last?->status,
                    'is_pending_result' => $last?->isPending(),
                    'PENDING_constant' => \App\Models\SellerApplication::PENDING,
                ]);
                if ($last?->isPending()) {
                    \Illuminate\Support\Facades\Log::debug('SellApply submit: THROWING DomainException - isPending true');
                    throw new \DomainException('You already have an application under review.');
                }
                \Illuminate\Support\Facades\Log::debug('SellApply submit: before reapplyAt check');
                if ($at = self::reapplyAt($last)) {
                    \Illuminate\Support\Facades\Log::debug('SellApply submit: THROWING DomainException - reapplyAt', ['at' => $at->toIso8601String()]);
                    throw new \DomainException(self::cooldownMessage($at));
                }
                \Illuminate\Support\Facades\Log::debug('SellApply submit: passed all checks, creating application');

                $application = new SellerApplication($data);
                $application->user()->associate($user);
                $application->status = SellerApplication::PENDING;
                $application->kyc_status = SellerApplication::KYC_PENDING;
                $application->fill($kycPaths);
                $application->save();

                // So the number is on the seller card once approved.
                $user->fill(['phone' => $data['phone'], 'whatsapp' => $data['whatsapp']])->save();
            });
        } catch (\DomainException $e) {
            $this->addError('phone', $e->getMessage());

            // Clean up uploaded files on error
            foreach ($kycPaths as $path) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($path);
            }

            return;
        } catch (QueryException $e) {
            \Illuminate\Support\Facades\Log::debug('SellApply submit: QueryException caught', [
                'error_code' => $e->getCode(),
                'error_info' => $e->errorInfo ?? [],
                'message' => $e->getMessage(),
                'is_unique_violation' => self::isUniqueViolation($e),
            ]);
            // The partial unique index (one pending application per user) caught a race. SQLite reports it as
            // error 19 / SQLSTATE 23000, PostgreSQL as 23505. MySQL has no partial indexes: if the app moves
            // there, add a unique index on a generated column (user_id when status = 'pending', else NULL).
            if (! self::isUniqueViolation($e)) {
                throw $e;
            }
            $this->addError('phone', 'You already have an application under review.');

            // Clean up uploaded files on error
            foreach ($kycPaths as $path) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($path);
            }

            return;
        }

        $this->reset('agree', 'id_card', 'selfie', 'proof_of_address');
        session()->flash('status', 'Application sent. We usually review it within 24 hours.');
    }

    /** After a rejection, one new application per COOLDOWN_HOURS: when the user may apply again, or null if now. */
    public static function reapplyAt(?SellerApplication $last): ?\Illuminate\Support\Carbon
    {
        if (! $last?->isRejected()) {
            return null;
        }

        $at = $last->created_at->copy()->addHours(self::COOLDOWN_HOURS);

        return $at->isFuture() ? $at : null;
    }

    public static function cooldownMessage(\Illuminate\Support\Carbon $at): string
    {
        return 'You can apply again '.$at->diffForHumans(['parts' => 2, 'join' => true]).' ('.$at->format('j M, g:ia').').';
    }

    private static function isUniqueViolation(QueryException $e): bool
    {
        return in_array((string) $e->getCode(), ['23000', '23505'], true)
            || (int) ($e->errorInfo[1] ?? 0) === 19
            || in_array((string) ($e->errorInfo[0] ?? ''), ['23000', '23505'], true);
    }

    public static function normalisePhone(string $value): string
    {
        return preg_replace('/[\s\-().]/', '', trim($value)) ?? '';
    }
}; ?>

<div class="mx-auto w-full max-w-3xl space-y-8">
    <div>
        <p class="text-xs font-semibold tracking-[0.18em] text-brand-700 uppercase dark:text-brand-400">Sell on AutoSwap</p>
        <flux:heading size="xl" level="1" class="mt-1 font-display">Become a verified seller</flux:heading>
        <flux:subheading class="mt-1">Every seller on AutoSwap is checked by our team, so buyers can trust the listings. It takes two minutes.</flux:subheading>
    </div>

    <ol class="grid gap-3 sm:grid-cols-3" aria-label="How selling works">
        @foreach ([['1', 'Apply', 'Tell us who you are and how buyers can reach you.'], ['2', 'Get verified', 'We review applications, usually within 24 hours.'], ['3', 'List your car', 'Add photos and a price. Listings go live after a quick check.']] as [$n, $t, $d])
            <li class="flex gap-3 rounded-2xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
                <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-brand-600 text-sm font-bold text-white">{{ $n }}</span>
                <span><span class="block font-semibold text-zinc-900 dark:text-white">{{ $t }}</span><span class="text-sm text-zinc-600 dark:text-zinc-400">{{ $d }}</span></span>
            </li>
        @endforeach
    </ol>

    @if (session('status'))
        <flux:callout variant="success" icon="check-circle" heading="{{ session('status') }}" data-test="apply-flash" />
    @endif

    @if ($application?->isPending())
        <div class="rounded-3xl border border-sky-200 bg-sky-50 p-6 dark:border-sky-400/20 dark:bg-sky-400/10" role="status" data-test="application-pending">
            <div class="flex items-start gap-4">
                <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-sky-600 text-white"><flux:icon.clock class="size-6" /></span>
                <div>
                    <flux:heading size="lg">Under review</flux:heading>
                    <p class="mt-1 text-sm text-sky-900 dark:text-sky-200">We received your application on {{ $application->created_at->format('j M Y, g:ia') }}. We usually review applications within 24 hours. You'll see a notification on your dashboard when it's done.</p>
                    <dl class="mt-4 grid gap-x-6 gap-y-1 text-sm sm:grid-cols-2">
                        <div><dt class="inline text-zinc-500">Type:</dt> <dd class="inline font-medium">{{ $application->typeLabel() }}</dd></div>
                        <div><dt class="inline text-zinc-500">Phone:</dt> <dd class="inline font-medium">{{ $application->phone }}</dd></div>
                        <div><dt class="inline text-zinc-500">Location:</dt> <dd class="inline font-medium">{{ $application->city }}, {{ $application->state }}</dd></div>
                        @if ($application->business_name)
                            <div><dt class="inline text-zinc-500">Business:</dt> <dd class="inline font-medium">{{ $application->business_name }}</dd></div>
                        @endif
                    </dl>
                    <div class="mt-5"><flux:button href="{{ route('cars.index') }}" icon="magnifying-glass">Browse cars meanwhile</flux:button></div>
                </div>
            </div>
        </div>
    @else
        @if ($application?->isRejected())
            <flux:callout variant="danger" icon="exclamation-triangle" data-test="application-rejected">
                <flux:callout.heading>Your last application wasn't approved</flux:callout.heading>
                <flux:callout.text>
                    {{ $application->admin_note }}
                    @if ($reapplyAt)
                        <span class="mt-1 block font-semibold" data-test="reapply-cooldown">{{ $cooldownMessage }}</span>
                    @else
                        You can update your details and apply again below.
                    @endif
                </flux:callout.text>
            </flux:callout>
        @endif

        <form wire:submit="submit" class="space-y-6 rounded-3xl border border-zinc-200 bg-white p-6 shadow-sm sm:p-8 dark:border-zinc-700 dark:bg-zinc-900" data-test="apply-form" novalidate>
            <flux:heading size="lg" class="font-display">Seller application</flux:heading>

            <flux:radio.group wire:model.live="seller_type" label="I'm selling as" class="grid gap-3 sm:grid-cols-2" variant="cards">
                @foreach ($types as $value => $label)
                    <flux:radio value="{{ $value }}" label="{{ $label }}" description="{{ $value === 'dealer' ? 'A car dealership or business with stock.' : 'Selling my own car(s).' }}" />
                @endforeach
            </flux:radio.group>

            @if ($seller_type === 'dealer')
                <flux:input wire:model="business_name" label="Business name" placeholder="e.g. Lekki Auto Hub" autocomplete="organization" />
            @endif

            <div class="grid gap-5 sm:grid-cols-2">
                <flux:input wire:model="phone" type="tel" label="Phone number" placeholder="0803 123 4567" autocomplete="tel" inputmode="tel" />
                <div class="space-y-2">
                    @unless ($whatsappSame)
                        <flux:input wire:model="whatsapp" type="tel" label="WhatsApp number (optional)" placeholder="0803 123 4567" inputmode="tel" />
                    @else
                        <flux:label>WhatsApp number</flux:label>
                    @endunless
                    <flux:checkbox wire:model.live="whatsappSame" label="Same as my phone number" />
                </div>
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <flux:select wire:model.live="state" label="State" placeholder="Choose a state">
                    @foreach ($states as $s)
                        <flux:select.option value="{{ $s }}">{{ $s }}</flux:select.option>
                    @endforeach
                </flux:select>
                <div>
                    <flux:input wire:model="city" label="City / area" placeholder="e.g. Ikeja" list="apply-cities" autocomplete="address-level2" />
                    <datalist id="apply-cities">
                        @foreach ($cities as $c)
                            <option value="{{ $c }}"></option>
                        @endforeach
                    </datalist>
                </div>
            </div>

            <flux:textarea wire:model="about" label="About you (optional)" rows="3" placeholder="How long you've been selling cars, where buyers can inspect them, anything that helps us verify you." />

            <flux:heading size="lg" class="font-display mt-4">Identity verification (KYC)</flux:heading>
            <p class="text-sm text-zinc-600 dark:text-zinc-400 mb-4">Upload documents so we can verify your identity. Required for dealers, recommended for individuals.</p>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <flux:label>ID Card (Driver's License, NIN, Voter's Card)</flux:label>
                    <input type="file" wire:model="id_card" accept="image/*" class="mt-1 block w-full text-sm text-zinc-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-medium file:bg-brand-50 file:text-brand-700 hover:file:bg-brand-100 dark:file:bg-brand-900/30 dark:file:text-brand-300" />
                    @error('id_card')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <flux:label>Selfie (hold your ID card next to your face)</flux:label>
                    <input type="file" wire:model="selfie" accept="image/*" class="mt-1 block w-full text-sm text-zinc-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-medium file:bg-brand-50 file:text-brand-700 hover:file:bg-brand-100 dark:file:bg-brand-900/30 dark:file:text-brand-300" />
                    @error('selfie')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>
            </div>
            <div>
                <flux:label>Proof of Address (Utility bill, bank statement - max 3 months old)</flux:label>
                <input type="file" wire:model="proof_of_address" accept="image/*,application/pdf" class="mt-1 block w-full text-sm text-zinc-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-medium file:bg-brand-50 file:text-brand-700 hover:file:bg-brand-100 dark:file:bg-brand-900/30 dark:file:text-brand-300" />
                @error('proof_of_address')
                    <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div class="rounded-2xl bg-zinc-50 p-4 text-sm text-zinc-700 dark:bg-zinc-800/60 dark:text-zinc-300">
                <p class="font-semibold text-zinc-900 dark:text-white">Listing rules</p>
                <ul class="mt-2 list-disc space-y-1 pl-5">
                    <li>Only list cars you own or are authorised to sell.</li>
                    <li>Use real, recent photos of the actual car, and an honest description and price.</li>
                    <li>No duplicate listings, and mark a car sold once it's gone.</li>
                    <li>Never ask a buyer to pay outside AutoSwap before an inspection.</li>
                </ul>
            </div>

            <flux:checkbox wire:model="agree" label="I agree to the listing rules" />

            <div class="flex flex-col-reverse gap-3 border-t border-zinc-100 pt-5 sm:flex-row sm:justify-end dark:border-zinc-800">
                <flux:button href="{{ route('dashboard') }}" variant="ghost">Cancel</flux:button>
                <flux:button type="submit" variant="primary" icon="paper-airplane" wire:loading.attr="disabled" wire:target="submit" :disabled="(bool) $reapplyAt">Send application</flux:button>
            </div>
        </form>
    @endif
</div>
