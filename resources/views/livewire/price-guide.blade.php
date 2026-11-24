<div class="flex h-full flex-col rounded-3xl border border-zinc-200 bg-white p-6 shadow-sm sm:p-8 dark:border-zinc-800 dark:bg-zinc-900">
    <div class="mb-6 flex items-start gap-4">
        <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-brand-100 text-brand-800 dark:bg-brand-400/15 dark:text-brand-300">
            <flux:icon.scale class="size-6" />
        </span>
        <div>
            <h3 class="font-display text-xl font-bold text-zinc-900 dark:text-white">What is my car worth?</h3>
            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">A price range based on comparable cars listed on AutoSwap.</p>
        </div>
    </div>

    <form wire:submit="estimate" class="space-y-5">
        @include('partials.car-value-fields', ['prefix' => 'pg'])
        <flux:button type="submit" variant="primary" class="w-full" icon="sparkles">
            <span wire:loading.remove wire:target="estimate">Get price range</span>
            <span wire:loading wire:target="estimate">Checking listings…</span>
        </flux:button>
    </form>

    <div class="mt-6" aria-live="polite">
        @if ($checked && $result)
            <div class="rounded-2xl bg-zinc-50 p-5 dark:bg-zinc-800/60" data-test="price-guide-result">
                <p class="text-xs font-semibold tracking-wider text-zinc-500 uppercase">Estimated range</p>
                <div class="mt-4 grid grid-cols-3 gap-2 text-center">
                    <div>
                        <p class="text-xs text-zinc-500">Low</p>
                        <x-naira :kobo="$result['low']" class="mt-1 block font-semibold text-zinc-800 dark:text-zinc-200" />
                    </div>
                    <div class="rounded-xl bg-white py-2 shadow-sm ring-1 ring-brand-600/20 dark:bg-zinc-900 dark:ring-brand-400/30">
                        <p class="text-xs text-brand-700 dark:text-brand-400">Typical</p>
                        <x-naira :kobo="$result['median']" class="mt-1 block font-display text-lg font-bold text-zinc-900 dark:text-white" />
                    </div>
                    <div>
                        <p class="text-xs text-zinc-500">High</p>
                        <x-naira :kobo="$result['high']" class="mt-1 block font-semibold text-zinc-800 dark:text-zinc-200" />
                    </div>
                </div>
                <p class="mt-4 text-xs text-zinc-500 dark:text-zinc-400">
                    Estimate from {{ $result['sample_size'] }} comparable {{ Str::plural('listing', $result['sample_size']) }} ({{ strtolower($result['basis']) }}).
                    @if ($result['broad_match'])
                        Not enough {{ $make }} {{ $model }} data yet, so this uses other {{ $make }} models and is less precise.
                    @endif
                    This is an estimate, not an appraisal.
                </p>
            </div>
        @elseif ($checked)
            <flux:callout icon="information-circle" variant="secondary" data-test="price-guide-empty">
                <flux:callout.heading>Not enough data yet</flux:callout.heading>
                <flux:callout.text>We don't have enough comparable {{ $make }} listings to estimate this car. Try a nearby year, or check back as more cars are listed.</flux:callout.text>
            </flux:callout>
        @else
            <ul class="space-y-3 rounded-2xl border border-dashed border-zinc-200 p-5 text-sm text-zinc-600 dark:border-zinc-700 dark:text-zinc-400">
                <li class="flex gap-2"><flux:icon.check variant="mini" class="size-5 shrink-0 text-brand-600 dark:text-brand-400" /> Based on similar make, model and year listed on AutoSwap</li>
                <li class="flex gap-2"><flux:icon.check variant="mini" class="size-5 shrink-0 text-brand-600 dark:text-brand-400" /> Shows a low, typical and high price, not just one number</li>
                <li class="flex gap-2"><flux:icon.check variant="mini" class="size-5 shrink-0 text-brand-600 dark:text-brand-400" /> Free, with no sign-up needed</li>
            </ul>
        @endif
    </div>
</div>
