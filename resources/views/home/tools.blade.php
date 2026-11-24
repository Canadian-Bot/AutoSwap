<section id="tools" class="scroll-mt-16 bg-white py-16 sm:py-24 dark:bg-zinc-900/40" aria-labelledby="tools-heading">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <x-section-heading id="tools-heading" eyebrow="Free tools" title="Know the numbers before you deal"
            subtitle="Check what a car is worth from real AutoSwap listings, and plan your monthly repayments." />

        <div class="grid gap-6 lg:grid-cols-2">
            <livewire:price-guide />

            {{-- Car loan calculator (client side) --}}
            <div x-data="loanCalculator" class="flex h-full flex-col rounded-3xl border border-zinc-200 bg-white p-6 shadow-sm sm:p-8 dark:border-zinc-800 dark:bg-zinc-900" data-test="loan-calculator">
                <div class="mb-6 flex items-start gap-4">
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-800 dark:bg-amber-400/15 dark:text-amber-300">
                        <flux:icon.calculator class="size-6" />
                    </span>
                    <div>
                        <h3 class="font-display text-xl font-bold text-zinc-900 dark:text-white">Car loan calculator</h3>
                        <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">Estimate your monthly repayment.</p>
                    </div>
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="loan-price" class="mb-2 block text-sm font-medium text-zinc-800 dark:text-white">Car price (₦)</label>
                        <input id="loan-price" type="number" min="0" step="50000" inputmode="numeric" x-model.number="price"
                               class="h-10 w-full rounded-lg border border-zinc-200 bg-white px-3 text-sm shadow-xs focus:ring-2 focus:ring-brand-600 focus:outline-none dark:border-white/10 dark:bg-white/10">
                    </div>
                    <div>
                        <label for="loan-deposit" class="mb-2 flex justify-between text-sm font-medium text-zinc-800 dark:text-white">
                            Deposit <span class="text-zinc-500" x-text="depositPct + '%'"></span>
                        </label>
                        <input id="loan-deposit" type="range" min="0" max="90" step="5" x-model.number="depositPct" class="w-full accent-brand-600">
                    </div>
                    <div>
                        <label for="loan-rate" class="mb-2 block text-sm font-medium text-zinc-800 dark:text-white">Interest rate (% per year)</label>
                        <input id="loan-rate" type="number" min="0" max="100" step="0.5" x-model.number="rate"
                               class="h-10 w-full rounded-lg border border-zinc-200 bg-white px-3 text-sm shadow-xs focus:ring-2 focus:ring-brand-600 focus:outline-none dark:border-white/10 dark:bg-white/10">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="loan-term" class="mb-2 flex justify-between text-sm font-medium text-zinc-800 dark:text-white">
                            Term <span class="text-zinc-500" x-text="months + ' months'"></span>
                        </label>
                        <input id="loan-term" type="range" min="12" max="60" step="6" x-model.number="months" class="w-full accent-brand-600">
                        <div class="mt-1 flex justify-between text-xs text-zinc-400"><span>12</span><span>60</span></div>
                    </div>
                </div>

                <div class="mt-6 rounded-2xl bg-zinc-950 p-5 text-white dark:bg-black/40">
                    <p class="text-xs tracking-wider text-zinc-400 uppercase">Estimated monthly payment</p>
                    <p class="mt-1 font-display text-3xl font-bold tabular-nums" x-text="naira(monthly)">₦0</p>
                    <dl class="mt-4 grid grid-cols-3 gap-3 text-xs">
                        <div><dt class="text-zinc-400">Deposit</dt><dd class="mt-0.5 font-semibold tabular-nums" x-text="naira(deposit)"></dd></div>
                        <div><dt class="text-zinc-400">Loan amount</dt><dd class="mt-0.5 font-semibold tabular-nums" x-text="naira(principal)"></dd></div>
                        <div><dt class="text-zinc-400">Total interest</dt><dd class="mt-0.5 font-semibold tabular-nums" x-text="naira(totalInterest)"></dd></div>
                    </dl>
                </div>
                <p class="mt-4 text-xs text-zinc-500">Estimate only. Actual rates, fees and approval depend on your lender. AutoSwap does not offer loans.</p>
            </div>
        </div>
    </div>
</section>
