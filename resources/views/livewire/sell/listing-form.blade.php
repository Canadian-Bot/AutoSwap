<?php

use App\Enums\CarCondition;
use App\Enums\CarStatus;
use App\Enums\Transmission;
use App\Models\Car;
use App\Models\CarImage;
use App\Services\CarValuation;
use App\Services\ListingService;
use App\Support\CarCatalog;
use App\Support\ImageProcessor;
use App\Support\InvalidImageException;
use App\Support\Naira;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\Volt\Component;
use Livewire\WithFileUploads;

/**
 * Sell form for verified sellers: /sell/new (create) and /sell/{car}/edit (edit). One page with numbered
 * sections and a sticky progress card. Saving goes through App\Services\ListingService.
 *
 * Every action re-checks authorisation in hydrate(), because Livewire actions are public endpoints.
 * user_id, status, featured and views are not properties here, so they can't be set from the browser.
 */
new #[Layout('components.layouts.app')] #[Title('Sell your car')] class extends Component {
    use WithFileUploads;

    public const MIN_PHOTOS = 3;
    public const MAX_PHOTO_KB = 5120;
    public const DAILY_SUBMISSIONS = 10;

    #[Locked]
    public ?int $carId = null;

    // 1. Car
    public string $make = '';
    public string $customMake = '';
    public string $model = '';
    public string $year = '';
    public string $body_type = '';
    public string $condition = '';
    public string $transmission = 'automatic';
    public string $fuel_type = '';
    public string $color = '';
    public string $mileage = '';
    public string $vin = '';

    // 2. Photos: `uploads` receives new files; `order` is the arranged list of keys ("e{id}" = saved
    // photo, "n…" = new upload kept in `newFiles`). Both are changed only by the actions below.
    public $uploads = [];

    #[Locked]
    public array $order = [];

    #[Locked]
    public array $newFiles = [];

    // 3. Price & location
    public string $price = '';
    public string $state = '';
    public string $city = '';

    // 4. Description & swap
    public string $description = '';
    public bool $open_to_swap = false;
    public string $swap_preferences = '';

    // 5. Review
    public bool $confirm = false;

    /** Set after a successful save: 'pending', 'draft' or 'live'. */
    #[Locked]
    public ?string $savedAs = null;

    /** Set when the owner opens a car they can't edit (reserved): the page explains why instead of showing the form. */
    #[Locked]
    public ?string $lockedReason = null;

    private ?Car $loadedCar = null;

    public static function maxPhotos(): int
    {
        return (int) config('autoswap.max_images', 10);
    }

    public function mount(?Car $car = null)
    {
        $user = auth()->user();

        if ($car?->exists) {
            // A reserved car's owner gets a page explaining why it's locked; anyone else who can't edit gets a 403.
            if ($car->status === CarStatus::Reserved && $car->user_id === $user->id) {
                $this->lockedReason = \App\Policies\CarPolicy::lockedReason($user, $car);
                $this->loadedCar = $car;

                return;
            }

            abort_unless($user->can('update', $car), 403);
            $this->carId = $car->id;
            $this->loadedCar = $car;
            $this->fillFrom($car);

            return;
        }

        if (! $user->can('create', Car::class)) {
            return $this->redirectRoute('sell.start', navigate: true);
        }

        $application = $user->latestSellerApplication();
        $this->state = (string) ($application->state ?? '');
        $this->city = (string) ($application->city ?? '');
    }

    /** Subsequent requests (every action and upload): the user must still be allowed. */
    public function hydrate(): void
    {
        $user = auth()->user();
        abort_unless($user && $this->lockedReason === null, 403);

        if ($this->carId) {
            abort_unless($user->can('update', $this->car()), 403);
        } else {
            abort_unless($user->can('create', Car::class), 403);
        }
    }

    private function car(): ?Car
    {
        if (! $this->carId) {
            return null;
        }

        return $this->loadedCar ??= Car::with('images')->findOrFail($this->carId);
    }

    private function fillFrom(Car $car): void
    {
        $makes = config('autoswap.makes');
        $this->make = in_array($car->make, $makes, true) ? $car->make : 'other';
        $this->customMake = $this->make === 'other' ? $car->make : '';
        $this->model = $car->model;
        $this->year = (string) $car->year;
        $this->body_type = (string) $car->body_type;
        $this->condition = $car->condition->value;
        $this->transmission = $car->transmission->value;
        $this->fuel_type = (string) $car->fuel_type;
        $this->color = (string) $car->color;
        $this->mileage = number_format($car->mileage_km);
        $this->vin = (string) $car->vin;
        $this->price = number_format(intdiv($car->price, 100));
        $this->state = $car->state;
        $this->city = $car->city;
        $this->description = (string) $car->description;
        $this->open_to_swap = (bool) $car->open_to_swap;
        $this->swap_preferences = (string) $car->swap_preferences;
        $this->order = $car->images->map(fn (CarImage $i) => 'e'.$i->id)->all();
        $this->newFiles = [];
    }

    public function with(): array
    {
        $valuation = app(CarValuation::class);
        $car = $this->car();
        $make = $this->finalMake();

        $models = collect(CarCatalog::all())->where('make', $make)->pluck('model')
            ->merge($make !== '' ? Car::query()->publiclyVisible()->where('make', $make)->distinct()->pluck('model') : [])
            ->unique()->sort()->values();

        $estimate = null;
        if ($make !== '' && trim($this->model) !== '' && ctype_digit($this->year) && CarCondition::tryFrom($this->condition)) {
            $estimate = $valuation->estimate($make, $this->model, (int) $this->year, CarCondition::from($this->condition));
        }

        $photos = $this->photoItems($car);
        $priceNaira = $this->digits($this->price);
        $progress = [
            'car' => $make !== '' && trim($this->model) !== '' && $this->year !== '' && $this->body_type !== '' && $this->condition !== '' && $this->fuel_type !== '' && $this->mileage !== '',
            'photos' => count($photos) >= self::MIN_PHOTOS,
            'price' => $priceNaira > 0 && $this->state !== '' && trim($this->city) !== '',
            'description' => mb_strlen(trim($this->description)) >= 30,
        ];

        return [
            'car' => $car,
            'makes' => config('autoswap.makes'),
            'models' => $models,
            'years' => range(now()->year + 1, 1980),
            'bodyTypes' => config('autoswap.body_types'),
            'fuelTypes' => config('autoswap.fuel_types'),
            'conditions' => CarCondition::options(),
            'transmissions' => collect(Transmission::cases())->mapWithKeys(fn ($t) => [$t->value => $t->label()])->all(),
            'colors' => CarCatalog::colors(),
            'states' => config('autoswap.states'),
            'cities' => CarCatalog::cities()[$this->state] ?? [],
            'photos' => $photos,
            'maxPhotos' => self::maxPhotos(),
            'estimate' => $estimate,
            'progress' => $progress,
            'previewTitle' => trim(($this->year ?: '').' '.$make.' '.trim($this->model)) ?: 'Your car',
            'previewPrice' => $priceNaira > 0 ? Naira::format($priceNaira * 100) : '₦ —',
            'isLive' => $car && in_array($car->status, [CarStatus::Active, CarStatus::Reserved], true),
            'lockedCar' => $this->lockedReason ? $this->loadedCar : null,
        ];
    }

    /** @return list<array{key:string, url:string, name:string, new:bool}> */
    private function photoItems(?Car $car): array
    {
        $existing = $car ? $car->images->keyBy(fn (CarImage $i) => 'e'.$i->id) : collect();

        return collect($this->order)->map(function (string $key) use ($existing) {
            if (isset($this->newFiles[$key]) && $this->newFiles[$key] instanceof TemporaryUploadedFile) {
                $file = $this->newFiles[$key];

                return ['key' => $key, 'url' => $file->isPreviewable() ? $file->temporaryUrl() : '', 'name' => $file->getClientOriginalName(), 'new' => true];
            }

            $image = $existing->get($key);

            return $image ? ['key' => $key, 'url' => $image->thumb_url, 'name' => $image->alt ?: 'Photo', 'new' => false] : null;
        })->filter()->values()->all();
    }

    // ---- Photos -------------------------------------------------------------------------------

    /** New files arrive here (click or drag & drop). Valid ones join the arranged list. */
    public function updatedUploads(): void
    {
        $files = array_values(array_filter(is_array($this->uploads) ? $this->uploads : [$this->uploads]));
        $this->uploads = [];
        $this->resetErrorBag(['uploads', 'order']);

        $processor = app(ImageProcessor::class);
        $room = self::maxPhotos() - count($this->order);
        $skipped = 0;

        foreach ($files as $file) {
            if (! $file instanceof TemporaryUploadedFile) {
                continue;
            }

            $name = Str::limit($file->getClientOriginalName(), 40);

            if (self::isHeic($file)) {
                $this->addError('uploads', "{$name}: iPhone HEIC photos aren't supported. Please export as JPG, or set Camera → Formats → Most Compatible.");
                $file->delete();

                continue;
            }

            if ($room <= 0) {
                $skipped++;
                $file->delete();

                continue;
            }

            $validator = Validator::make(['photo' => $file], [
                'photo' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.self::MAX_PHOTO_KB],
            ], [
                'photo.image' => 'is not a photo. Use a JPG, PNG or WebP image.',
                'photo.mimes' => 'is not supported. Use a JPG, PNG or WebP image.',
                'photo.max' => 'is bigger than 5MB.',
            ]);

            if ($validator->fails()) {
                $this->addError('uploads', "{$name} ".$validator->errors()->first('photo'));
                $file->delete();

                continue;
            }

            try {
                $processor->inspect($file->getRealPath());
            } catch (InvalidImageException $e) {
                $this->addError('uploads', "{$name}: ".$e->getMessage());
                $file->delete();

                continue;
            }

            $key = 'n'.Str::lower(Str::random(12));
            $this->newFiles[$key] = $file;
            $this->order[] = $key;
            $room--;
        }

        if ($skipped > 0) {
            $this->addError('uploads', "You can add up to ".self::maxPhotos()." photos, so {$skipped} ".Str::plural('photo', $skipped).' were not added.');
        }
    }

    public function movePhoto(string $key, int $direction): void
    {
        $from = array_search($key, $this->order, true);
        if ($from === false) {
            return;
        }

        $to = $from + ($direction < 0 ? -1 : 1);
        if ($to < 0 || $to >= count($this->order)) {
            return;
        }

        [$this->order[$from], $this->order[$to]] = [$this->order[$to], $this->order[$from]];
    }

    public function makeCover(string $key): void
    {
        if (! in_array($key, $this->order, true)) {
            return;
        }

        $this->order = array_values(array_merge([$key], array_diff($this->order, [$key])));
    }

    public function removePhoto(string $key): void
    {
        $this->order = array_values(array_diff($this->order, [$key]));

        if (isset($this->newFiles[$key])) {
            if ($this->newFiles[$key] instanceof TemporaryUploadedFile) {
                $this->newFiles[$key]->delete();
            }
            unset($this->newFiles[$key]);
        }
    }

    // ---- Saving -------------------------------------------------------------------------------

    public function submit(ListingService $listings): void
    {
        $this->persist($listings, true);
    }

    public function saveDraft(ListingService $listings): void
    {
        $this->persist($listings, false);
    }

    private function persist(ListingService $listings, bool $submit): void
    {
        $user = auth()->user();
        $car = $this->car();

        if ($car) {
            Gate::authorize('update', $car);
        } else {
            Gate::authorize('create', Car::class);
        }

        // A live listing can't become a draft: "Save draft" on it uses the full submit rules (and counts).
        $submit = $submit || ListingService::mustSubmit($car);

        $limiterKey = 'listing-submissions:'.$user->id;
        $counts = $submit || ! $car;
        if ($counts && RateLimiter::tooManyAttempts($limiterKey, self::DAILY_SUBMISSIONS)) {
            $this->addError('form', 'You have reached the limit of '.self::DAILY_SUBMISSIONS.' submissions a day. Please try again tomorrow.');

            return;
        }

        $data = $this->validatedData($submit, $car);

        $photos = collect($this->order)->map(fn (string $key) => str_starts_with($key, 'e')
            ? (int) substr($key, 1)
            : ($this->newFiles[$key] ?? null))->filter()->values()->all();

        try {
            $result = $listings->save($user, $car, $data, $photos, $submit);
        } catch (InvalidImageException $e) {
            $this->addError('uploads', $e->getMessage());

            return;
        }

        if ($counts) {
            RateLimiter::hit($limiterKey, 86400);
        }

        foreach ($this->newFiles as $file) {
            if ($file instanceof TemporaryUploadedFile && $file->exists()) {
                $file->delete();
            }
        }

        $saved = $result['car'];
        $this->carId = $saved->id;
        $this->loadedCar = $saved->load('images');
        $this->fillFrom($saved);
        $this->confirm = false;
        $this->savedAs = match (true) {
            $saved->status === CarStatus::Pending => 'pending',
            $saved->status === CarStatus::Inactive => 'draft',
            default => 'live',
        };
    }

    /** @return array<string, mixed> car attributes for ListingService */
    private function validatedData(bool $submit, ?Car $car): array
    {
        $input = [
            'make' => $this->make,
            'customMake' => trim($this->customMake),
            'model' => trim($this->model),
            'year' => $this->year,
            'body_type' => $this->body_type,
            'condition' => $this->condition,
            'transmission' => $this->transmission,
            'fuel_type' => $this->fuel_type,
            'color' => trim($this->color),
            'mileage' => $this->mileage === '' ? null : $this->digits($this->mileage),
            'vin' => Str::upper(preg_replace('/\s+/', '', $this->vin) ?? ''),
            'price' => $this->price === '' ? null : $this->digits($this->price),
            'state' => $this->state,
            'city' => trim($this->city),
            'description' => trim($this->description),
            'open_to_swap' => $this->open_to_swap,
            'swap_preferences' => trim($this->swap_preferences),
            'order' => $this->order,
            'confirm' => $this->confirm,
        ];

        $max = self::maxPhotos();

        $validated = Validator::make($input, [
            'make' => ['required', Rule::in([...config('autoswap.makes'), 'other'])],
            'customMake' => ['nullable', 'required_if:make,other', 'string', 'max:40'],
            'model' => ['required', 'string', 'max:60'],
            'year' => ['required', 'integer', 'between:1980,'.(now()->year + 1)],
            'body_type' => ['required', Rule::in(config('autoswap.body_types'))],
            'condition' => ['required', Rule::enum(CarCondition::class)],
            'transmission' => ['required', Rule::enum(Transmission::class)],
            'fuel_type' => ['required', Rule::in(config('autoswap.fuel_types'))],
            'color' => ['nullable', 'string', 'max:40'],
            'mileage' => ['required', 'integer', 'between:0,2000000'],
            'vin' => ['nullable', 'regex:/^[A-HJ-NPR-Z0-9]{17}$/'],
            'price' => ['required', 'integer', 'between:100000,5000000000'],
            'state' => ['required', Rule::in(config('autoswap.states'))],
            'city' => ['required', 'string', 'max:60'],
            'description' => $submit ? ['required', 'string', 'min:30', 'max:3000'] : ['nullable', 'string', 'max:3000'],
            'open_to_swap' => ['boolean'],
            'swap_preferences' => ['nullable', 'string', 'max:500'],
            'order' => array_values(array_filter(['array', 'max:'.$max, $submit ? 'min:'.self::MIN_PHOTOS : null])),
            'confirm' => $submit ? ['accepted'] : ['nullable'],
        ], [
            'customMake.required_if' => 'Enter the make.',
            'year.between' => 'Choose a year between 1980 and '.(now()->year + 1).'.',
            'mileage.required' => 'Enter the mileage in km.',
            'mileage.between' => 'Enter a mileage between 0 and 2,000,000 km.',
            'vin.regex' => 'A VIN has 17 letters and numbers (no I, O or Q). Leave it empty if you don\'t have it.',
            'price.required' => 'Enter your asking price.',
            'price.between' => 'Enter a price between ₦100,000 and ₦5,000,000,000.',
            'description.min' => 'Write at least 30 characters so buyers know what they are getting.',
            'order.min' => 'Add at least '.self::MIN_PHOTOS.' photos.',
            'order.max' => 'You can add up to '.$max.' photos.',
            'confirm.accepted' => 'Please confirm you can sell this car and the photos are of it.',
        ], [
            'body_type' => 'body type', 'fuel_type' => 'fuel', 'customMake' => 'make',
        ])->validate();

        return [
            'make' => $validated['make'] === 'other' ? self::formatMake($validated['customMake']) : $validated['make'],
            'model' => $validated['model'],
            'year' => (int) $validated['year'],
            'body_type' => $validated['body_type'],
            'condition' => $validated['condition'],
            'transmission' => $validated['transmission'],
            'fuel_type' => $validated['fuel_type'],
            'color' => $validated['color'] ?: null,
            'mileage_km' => (int) $validated['mileage'],
            'vin' => $validated['vin'] ?: null,
            'price' => Naira::toKobo((int) $validated['price']),
            'state' => $validated['state'],
            'city' => $validated['city'],
            'description' => $validated['description'] ?: null,
            'open_to_swap' => (bool) $validated['open_to_swap'],
            'swap_preferences' => $validated['open_to_swap'] && $validated['swap_preferences'] !== '' ? $validated['swap_preferences'] : null,
        ];
    }

    public function editAgain(): void
    {
        $this->savedAs = null;
    }

    public function updatedMake(): void
    {
        if ($this->make !== 'other') {
            $this->customMake = '';
        }
    }

    /** iPhone HEIC/HEIF photos (by extension or MIME type): GD can't read them. */
    private static function isHeic(TemporaryUploadedFile $file): bool
    {
        $ext = Str::lower(pathinfo($file->getClientOriginalName(), PATHINFO_EXTENSION));
        $mime = Str::lower((string) $file->getMimeType());

        return in_array($ext, ['heic', 'heif'], true) || str_contains($mime, 'heic') || str_contains($mime, 'heif');
    }

    /** Keeps the seller's casing ("BYD", "McLaren"); only an all-lowercase entry gets a capital first letter. */
    public static function formatMake(string $make): string
    {
        $make = trim($make);

        return $make === Str::lower($make) ? Str::ucfirst($make) : $make;
    }

    private function finalMake(): string
    {
        return $this->make === 'other' ? trim($this->customMake) : $this->make;
    }

    private function digits(string $value): int
    {
        $digits = preg_replace('/\D/', '', $value) ?? '';

        return $digits === '' ? 0 : (int) substr($digits, 0, 12);
    }
}; ?>

@php
    $sectionCard = 'rounded-3xl border border-zinc-200 bg-white p-5 shadow-sm sm:p-7 dark:border-zinc-700 dark:bg-zinc-900';
    $stepBadge = 'flex size-8 shrink-0 items-center justify-center rounded-full bg-brand-600 text-sm font-bold text-white';
@endphp

<div class="mx-auto w-full max-w-6xl">
    @if ($lockedReason)
        <div class="mx-auto max-w-xl rounded-3xl border border-amber-200 bg-amber-50 p-8 text-center dark:border-amber-400/20 dark:bg-amber-400/10" role="status" data-test="edit-locked">
            <flux:icon.lock-closed class="mx-auto size-10 text-amber-600 dark:text-amber-400" />
            <flux:heading size="xl" level="1" class="mt-4 font-display">{{ $lockedCar?->title ?? 'Listing' }} can't be edited</flux:heading>
            <p class="mt-2 text-amber-900 dark:text-amber-200">{{ $lockedReason }}</p>
            <div class="mt-6 flex flex-col justify-center gap-2 sm:flex-row">
                <flux:button href="{{ route('my.listings') }}" variant="primary" icon="rectangle-stack" wire:navigate>My listings</flux:button>
                @if ($lockedCar)
                    <flux:button href="{{ route('cars.show', $lockedCar) }}" icon="eye">View listing</flux:button>
                @endif
            </div>
        </div>
    @elseif ($savedAs)
        {{-- Success screen --}}
        <div class="mx-auto max-w-xl rounded-3xl border border-zinc-200 bg-white p-8 text-center shadow-sm dark:border-zinc-700 dark:bg-zinc-900" role="status" data-test="listing-saved">
            <span class="mx-auto flex size-14 items-center justify-center rounded-2xl {{ $savedAs === 'draft' ? 'bg-zinc-600' : 'bg-brand-600' }} text-white">
                <flux:icon :icon="$savedAs === 'draft' ? 'document-text' : 'check-badge'" class="size-7" />
            </span>
            <flux:heading size="xl" level="1" class="mt-5 font-display">
                @switch($savedAs)
                    @case('pending') Submitted for review @break
                    @case('draft') Draft saved @break
                    @default Changes saved
                @endswitch
            </flux:heading>
            <p class="mt-2 text-zinc-600 dark:text-zinc-400">
                @switch($savedAs)
                    @case('pending') Your {{ $car->title }} is <strong>pending review</strong>. We check new listings quickly, usually within a few hours, and it goes live once approved. @break
                    @case('draft') Your {{ $car->title }} is saved as a draft. It isn't visible to buyers until you submit it for review. @break
                    @default Your {{ $car->title }} is still live. @if ($car->hasPriceDrop()) Buyers will see the price drop. @endif
                @endswitch
            </p>
            <div class="mt-6 flex flex-col justify-center gap-2 sm:flex-row">
                <flux:button href="{{ route('my.listings') }}" variant="primary" icon="rectangle-stack" wire:navigate>My listings</flux:button>
                <flux:button href="{{ route('cars.show', $car) }}" icon="eye">View listing</flux:button>
                <flux:button wire:click="editAgain" variant="ghost" icon="pencil-square">Keep editing</flux:button>
            </div>
        </div>
    @else
        <div class="mb-6 flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-semibold tracking-[0.18em] text-brand-700 uppercase dark:text-brand-400">{{ $car ? 'Edit listing' : 'Sell your car' }}</p>
                <flux:heading size="xl" level="1" class="mt-1 font-display">{{ $car ? $car->title : 'List your car' }}</flux:heading>
                <flux:subheading>{{ $car ? 'Update the details below.' : 'Five short sections. Listings go live after a quick review.' }}</flux:subheading>
            </div>
            @if ($car)
                <flux:badge :color="$car->status->color()" class="self-start" data-test="form-status">{{ $car->status->label() }}</flux:badge>
            @endif
        </div>

        @if ($car && $car->status === CarStatus::Rejected)
            <flux:callout variant="danger" icon="exclamation-triangle" class="mb-6" data-test="rejection-reason">
                <flux:callout.heading>This listing wasn't approved</flux:callout.heading>
                <flux:callout.text>{{ $car->rejection_reason }} Fix it below and submit it again.</flux:callout.text>
            </flux:callout>
        @elseif ($isLive)
            <flux:callout icon="information-circle" color="sky" class="mb-6" data-test="live-notice">
                <flux:callout.heading>Changes go live after review</flux:callout.heading>
                <flux:callout.text>This listing is live. Changing any detail, the description or swap preferences, adding or removing photos, raising the price, or cutting it by more than 30% sends it back for a quick review. Reordering photos and a price cut of up to 30% stay live (buyers see the price drop).</flux:callout.text>
            </flux:callout>
        @elseif ($car && $car->status === CarStatus::Pending)
            <flux:callout icon="clock" color="sky" class="mb-6">
                <flux:callout.text>This listing is waiting for review. You can still make changes.</flux:callout.text>
            </flux:callout>
        @endif

        @error('form')
            <flux:callout variant="danger" icon="exclamation-triangle" class="mb-6" data-test="form-error">
                <flux:callout.text>{{ $message }}</flux:callout.text>
            </flux:callout>
        @enderror

        <div class="lg:grid lg:grid-cols-[minmax(0,1fr)_19rem] lg:gap-8">
            <form wire:submit="submit" class="space-y-6" novalidate data-test="listing-form">
                {{-- 1. Car --}}
                <section class="{{ $sectionCard }}" aria-labelledby="sec-car">
                    <div class="mb-5 flex items-center gap-3">
                        <span class="{{ $stepBadge }}">1</span>
                        <flux:heading size="lg" id="sec-car" class="font-display">Car details</flux:heading>
                    </div>
                    <div class="grid gap-5 sm:grid-cols-2">
                        <flux:select wire:model.live="make" label="Make" placeholder="Choose a make">
                            @foreach ($makes as $m)
                                <flux:select.option value="{{ $m }}">{{ $m }}</flux:select.option>
                            @endforeach
                            <flux:select.option value="other">Other…</flux:select.option>
                        </flux:select>
                        @if ($make === 'other')
                            <flux:input wire:model.blur="customMake" label="Make (other)" placeholder="e.g. Chevrolet" />
                        @endif
                        <div>
                            <flux:input wire:model.blur="model" label="Model" placeholder="e.g. Camry" list="model-options" autocomplete="off" />
                            <datalist id="model-options">
                                @foreach ($models as $m)
                                    <option value="{{ $m }}"></option>
                                @endforeach
                            </datalist>
                        </div>
                        <flux:select wire:model.live="year" label="Year" placeholder="Choose a year">
                            @foreach ($years as $y)
                                <flux:select.option value="{{ $y }}">{{ $y }}</flux:select.option>
                            @endforeach
                        </flux:select>
                        <flux:select wire:model.live="condition" label="Condition" placeholder="Choose a condition">
                            @foreach ($conditions as $value => $label)
                                <flux:select.option value="{{ $value }}">{{ $label }}</flux:select.option>
                            @endforeach
                        </flux:select>
                        <flux:select wire:model.live="body_type" label="Body type" placeholder="Choose a body type">
                            @foreach ($bodyTypes as $b)
                                <flux:select.option value="{{ $b }}">{{ $b }}</flux:select.option>
                            @endforeach
                        </flux:select>
                        <flux:select wire:model.live="transmission" label="Transmission">
                            @foreach ($transmissions as $value => $label)
                                <flux:select.option value="{{ $value }}">{{ $label }}</flux:select.option>
                            @endforeach
                        </flux:select>
                        <flux:select wire:model.live="fuel_type" label="Fuel" placeholder="Choose a fuel type">
                            @foreach ($fuelTypes as $f)
                                <flux:select.option value="{{ $f }}">{{ $f }}</flux:select.option>
                            @endforeach
                        </flux:select>
                        <div>
                            <flux:input wire:model.blur="color" label="Colour" placeholder="e.g. Black" list="colour-options" autocomplete="off" />
                            <datalist id="colour-options">
                                @foreach ($colors as $c)
                                    <option value="{{ $c }}"></option>
                                @endforeach
                            </datalist>
                        </div>
                        <div x-data="formattedNumber">
                            <flux:input wire:model.blur="mileage" label="Mileage (km)" placeholder="e.g. 85,000" inputmode="numeric" x-on:input="format($event.target)" data-test="mileage-input" />
                        </div>
                        <flux:input wire:model.blur="vin" label="VIN (optional)" placeholder="17 characters" maxlength="17" class:input="uppercase placeholder:normal-case" description:trailing="Shown to buyers with the middle characters hidden." />
                    </div>
                </section>

                {{-- 2. Photos --}}
                <section class="{{ $sectionCard }}" aria-labelledby="sec-photos">
                    <div class="mb-1 flex items-center gap-3">
                        <span class="{{ $stepBadge }}">2</span>
                        <flux:heading size="lg" id="sec-photos" class="font-display">Photos</flux:heading>
                        <span class="ml-auto rounded-full px-2.5 py-1 text-xs font-semibold {{ count($photos) >= 3 ? 'bg-brand-50 text-brand-800 dark:bg-brand-400/10 dark:text-brand-300' : 'bg-zinc-100 text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300' }}" aria-live="polite" data-test="photo-counter">
                            {{ count($photos) }} / {{ $maxPhotos }} photos
                        </span>
                    </div>
                    <p class="mb-4 text-sm text-zinc-600 dark:text-zinc-400">Add 3 to {{ $maxPhotos }} photos: <strong>front, back, both sides, interior, dashboard/odometer and engine</strong>. Shoot in daylight, in landscape. The first photo is the cover.</p>

                    <div x-data="photoDrop"
                         x-on:livewire-upload-start="start()"
                         x-on:livewire-upload-progress="progress = $event.detail.progress"
                         x-on:livewire-upload-finish="finish()"
                         x-on:livewire-upload-error="fail()"
                         x-on:livewire-upload-cancel="finish()"
                         x-on:dragover.prevent="over = true"
                         x-on:dragleave.prevent="over = false"
                         x-on:drop.prevent="drop($event, {{ $maxPhotos }})">
                        <input id="photo-input" x-ref="input" type="file" multiple accept="image/jpeg,image/png,image/webp"
                               wire:model="uploads" class="peer sr-only" @disabled(count($photos) >= $maxPhotos) data-test="photo-input">
                        <label for="photo-input"
                               class="flex cursor-pointer flex-col items-center justify-center gap-2 rounded-2xl border-2 border-dashed px-4 py-8 text-center transition peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500 peer-disabled:cursor-not-allowed peer-disabled:opacity-60"
                               x-bind:class="over ? 'border-brand-500 bg-brand-50 dark:bg-brand-400/10' : 'border-zinc-300 hover:border-brand-500 hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-800/50'">
                            <flux:icon.photo class="size-9 text-brand-600 dark:text-brand-400" />
                            <span class="font-semibold text-zinc-900 dark:text-white">
                                @if (count($photos) >= $maxPhotos) You've added the maximum of {{ $maxPhotos }} photos @else Drag photos here or <span class="text-brand-700 underline dark:text-brand-400">choose files</span> @endif
                            </span>
                            <span class="text-xs text-zinc-500">JPG, PNG or WebP · up to 5MB each · at least 600px on the short side</span>
                        </label>

                        <div x-show="uploading" x-cloak class="mt-3" data-test="upload-progress">
                            <div class="mb-1 flex justify-between text-xs text-zinc-600 dark:text-zinc-400"><span>Uploading…</span><span x-text="progress + '%'"></span></div>
                            <div class="h-2 overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-800" role="progressbar" aria-label="Upload progress" aria-valuemin="0" aria-valuemax="100" x-bind:aria-valuenow="progress">
                                <div class="h-full rounded-full bg-brand-600 transition-[width] duration-200" x-bind:style="'width:' + progress + '%'"></div>
                            </div>
                        </div>
                        <p x-show="failed" x-cloak class="mt-2 text-sm text-red-600 dark:text-red-400" role="alert">The upload failed. Check your connection and try again (photos must be under 5MB).</p>
                    </div>

                    @if ($errors->has('uploads') || $errors->has('order'))
                        <ul class="mt-3 space-y-1 text-sm font-medium text-red-600 dark:text-red-400" role="alert" data-test="photo-errors">
                            @foreach ([...$errors->get('uploads'), ...$errors->get('order')] as $msg)
                                <li class="flex gap-1.5"><flux:icon.exclamation-circle variant="mini" class="size-4 shrink-0 translate-y-0.5" /> {{ $msg }}</li>
                            @endforeach
                        </ul>
                    @endif

                    @if (count($photos))
                        <ul class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-3" aria-label="Photos in display order" data-test="photo-grid">
                            @foreach ($photos as $i => $photo)
                                <li wire:key="photo-{{ $photo['key'] }}" class="group relative overflow-hidden rounded-2xl border border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-800" data-test="photo-item">
                                    <div class="relative aspect-[3/2]">
                                        @if ($photo['url'])
                                            <img src="{{ $photo['url'] }}" alt="Photo {{ $i + 1 }}{{ $i === 0 ? ' (cover)' : '' }}" class="size-full object-cover">
                                        @endif
                                        <span class="absolute top-2 left-2 rounded-md px-1.5 py-0.5 text-[11px] font-bold shadow {{ $i === 0 ? 'bg-brand-600 text-white' : 'bg-black/60 text-white' }}">{{ $i === 0 ? 'Cover' : '#'.($i + 1) }}</span>
                                        <button type="button" wire:click="removePhoto('{{ $photo['key'] }}')" class="absolute top-2 right-2 inline-flex size-8 items-center justify-center rounded-full bg-black/60 text-white hover:bg-red-600 focus-visible:ring-2 focus-visible:ring-white" aria-label="Remove photo {{ $i + 1 }}">
                                            <flux:icon.x-mark variant="mini" class="size-4" />
                                        </button>
                                    </div>
                                    <div class="flex items-center gap-1 p-1.5">
                                        <flux:button size="xs" variant="ghost" icon="chevron-left" wire:click="movePhoto('{{ $photo['key'] }}', -1)" :disabled="$i === 0" aria-label="Move photo {{ $i + 1 }} earlier" />
                                        <flux:button size="xs" variant="ghost" icon="chevron-right" wire:click="movePhoto('{{ $photo['key'] }}', 1)" :disabled="$i === count($photos) - 1" aria-label="Move photo {{ $i + 1 }} later" />
                                        @if ($i > 0)
                                            <flux:button size="xs" variant="ghost" icon="star" wire:click="makeCover('{{ $photo['key'] }}')" class="ml-auto" aria-label="Set photo {{ $i + 1 }} as cover">Cover</flux:button>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>

                {{-- 3. Price & location --}}
                <section class="{{ $sectionCard }}" aria-labelledby="sec-price">
                    <div class="mb-5 flex items-center gap-3">
                        <span class="{{ $stepBadge }}">3</span>
                        <flux:heading size="lg" id="sec-price" class="font-display">Price &amp; location</flux:heading>
                    </div>
                    <div class="grid gap-5 sm:grid-cols-2">
                        <div class="sm:col-span-2" x-data="formattedNumber">
                            <flux:input wire:model.blur="price" label="Asking price (₦)" placeholder="e.g. 18,500,000" inputmode="numeric" icon="banknotes" x-on:input="format($event.target)" data-test="price-input" />
                            @if ($estimate)
                                <p class="mt-2 inline-flex items-center gap-1.5 rounded-lg bg-brand-50 px-3 py-1.5 text-sm text-brand-900 dark:bg-brand-400/10 dark:text-brand-200" data-test="price-suggestion">
                                    <flux:icon.light-bulb variant="mini" class="size-4" />
                                    Similar cars on AutoSwap: <strong>{{ Naira::format($estimate->low) }} – {{ Naira::format($estimate->high) }}</strong>
                                </p>
                            @endif
                        </div>
                        <flux:select wire:model.live="state" label="State" placeholder="Choose a state">
                            @foreach ($states as $s)
                                <flux:select.option value="{{ $s }}">{{ $s }}</flux:select.option>
                            @endforeach
                        </flux:select>
                        <div>
                            <flux:input wire:model.blur="city" label="City / area" placeholder="e.g. Ikeja" list="city-options" autocomplete="off" />
                            <datalist id="city-options">
                                @foreach ($cities as $c)
                                    <option value="{{ $c }}"></option>
                                @endforeach
                            </datalist>
                        </div>
                    </div>
                </section>

                {{-- 4. Description & swap --}}
                <section class="{{ $sectionCard }}" aria-labelledby="sec-desc">
                    <div class="mb-5 flex items-center gap-3">
                        <span class="{{ $stepBadge }}">4</span>
                        <flux:heading size="lg" id="sec-desc" class="font-display">Description &amp; swap</flux:heading>
                    </div>
                    <div class="space-y-5">
                        <div>
                            <flux:textarea wire:model.blur="description" label="Description" rows="6" maxlength="3000"
                                placeholder="Service history, recent repairs, features, any faults, papers (customs, registration), and where buyers can inspect it." />
                            <p class="mt-1 text-right text-xs text-zinc-500" aria-live="polite"><span x-text="($wire.description || '').length">{{ mb_strlen($description) }}</span> / 3,000 (at least 30)</p>
                        </div>
                        <flux:switch wire:model.live="open_to_swap" label="Open to swap" description="Let buyers offer their car, plus or minus a cash top-up." />
                        @if ($open_to_swap)
                            <flux:textarea wire:model.blur="swap_preferences" label="What would you swap for? (optional)" rows="2" maxlength="500" placeholder="e.g. A Lexus ES or Honda Accord 2019+. I can add cash for a newer car." />
                        @endif
                    </div>
                </section>

                {{-- 5. Review & submit --}}
                <section class="{{ $sectionCard }}" aria-labelledby="sec-review">
                    <div class="mb-5 flex items-center gap-3">
                        <span class="{{ $stepBadge }}">5</span>
                        <flux:heading size="lg" id="sec-review" class="font-display">Review &amp; submit</flux:heading>
                    </div>

                    <div class="grid gap-6 sm:grid-cols-[16rem_minmax(0,1fr)]">
                        {{-- Card preview, like the cards buyers see --}}
                        <article class="overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-950" aria-label="Listing preview" data-test="listing-preview">
                            <div class="relative aspect-[3/2] bg-zinc-100 dark:bg-zinc-800">
                                @if ($photos && $photos[0]['url'])
                                    <img src="{{ $photos[0]['url'] }}" alt="" class="size-full object-cover">
                                @else
                                    <div class="flex size-full items-center justify-center text-zinc-400"><flux:icon.photo class="size-10" /></div>
                                @endif
                                @if ($open_to_swap)
                                    <span class="absolute top-2 left-2 inline-flex items-center gap-1 rounded-full bg-white/95 px-2 py-0.5 text-[11px] font-semibold text-brand-800 shadow dark:bg-zinc-950/90 dark:text-brand-300"><flux:icon.arrows-right-left variant="micro" class="size-3" /> Swap</span>
                                @endif
                            </div>
                            <div class="space-y-1.5 p-3">
                                <p class="font-display font-semibold text-zinc-900 dark:text-white">{{ $previewTitle }}</p>
                                <p class="font-display text-lg font-bold text-brand-700 dark:text-brand-400">{{ $previewPrice }}</p>
                                <p class="text-xs text-zinc-500">{{ $mileage !== '' ? $mileage.' km' : '— km' }} · {{ \App\Enums\Transmission::tryFrom($transmission)?->label() }} · {{ $fuel_type ?: '—' }}</p>
                                <p class="flex items-center gap-1 text-xs text-zinc-500"><flux:icon.map-pin variant="micro" class="size-3.5" /> {{ trim($city) !== '' ? $city.', ' : '' }}{{ $state ?: 'Location' }}</p>
                            </div>
                        </article>

                        <div class="space-y-4">
                            <flux:checkbox wire:model="confirm" label="I confirm I own this car or am authorised to sell it, and the photos are of this car." data-test="confirm" />

                            <div class="flex flex-col gap-2 sm:flex-row">
                                <flux:button type="submit" variant="primary" icon="paper-airplane" wire:loading.attr="disabled" wire:target="submit,saveDraft,uploads" data-test="submit-listing">
                                    {{ $isLive ? 'Save changes' : 'Submit for review' }}
                                </flux:button>
                                @unless ($isLive)
                                    <flux:button wire:click="saveDraft" icon="document-arrow-down" wire:loading.attr="disabled" wire:target="submit,saveDraft,uploads" data-test="save-draft">Save draft</flux:button>
                                @endunless
                            </div>
                            <p class="text-xs text-zinc-500">Our team checks every listing before it goes live, usually within a few hours. Drafts are only visible to you.</p>

                            @if ($errors->any())
                                <p class="text-sm font-medium text-red-600 dark:text-red-400" role="alert" data-test="form-has-errors">Please fix the highlighted fields above.</p>
                            @endif
                        </div>
                    </div>
                </section>
            </form>

            {{-- Sticky progress / summary --}}
            <aside class="mt-6 lg:mt-0" aria-label="Progress">
                <div class="space-y-4 lg:sticky lg:top-6">
                    <div class="{{ $sectionCard }} !p-5">
                        <p class="text-xs font-semibold tracking-wider text-zinc-500 uppercase">Your progress</p>
                        @php($done = collect($progress)->filter()->count())
                        <div class="mt-3 h-2 overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-800" role="progressbar" aria-label="Form progress" aria-valuemin="0" aria-valuemax="4" aria-valuenow="{{ $done }}">
                            <div class="h-full rounded-full bg-brand-600 transition-all duration-500" style="width: {{ $done * 25 }}%"></div>
                        </div>
                        <ul class="mt-4 space-y-2.5 text-sm">
                            @foreach (['car' => ['Car details', 'sec-car'], 'photos' => ['Photos ('.count($photos).'/'.$maxPhotos.')', 'sec-photos'], 'price' => ['Price & location', 'sec-price'], 'description' => ['Description', 'sec-desc']] as $key => [$label, $anchor])
                                <li>
                                    <a href="#{{ $anchor }}" class="flex items-center gap-2 {{ $progress[$key] ? 'text-zinc-900 dark:text-white' : 'text-zinc-500' }} hover:text-brand-700 dark:hover:text-brand-400">
                                        @if ($progress[$key])
                                            <flux:icon.check-circle variant="solid" class="size-5 text-brand-600 dark:text-brand-400" /><span class="sr-only">Done:</span>
                                        @else
                                            <span class="size-5 rounded-full border-2 border-zinc-300 dark:border-zinc-600" aria-hidden="true"></span><span class="sr-only">To do:</span>
                                        @endif
                                        {{ $label }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                    <div class="hidden rounded-3xl bg-zinc-950 p-5 text-sm text-zinc-300 lg:block">
                        <p class="font-display font-semibold text-white">Tips for a quick sale</p>
                        <ul class="mt-2 list-disc space-y-1 pl-4">
                            <li>Clean the car before taking photos.</li>
                            <li>Show the odometer and any scratches honestly.</li>
                            <li>Price within the suggested range to get more offers.</li>
                        </ul>
                    </div>
                </div>
            </aside>
        </div>
    @endif
</div>
