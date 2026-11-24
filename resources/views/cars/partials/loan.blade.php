<section class="rounded-3xl border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-900" aria-labelledby="loan-heading"
         x-data="loanMini({{ (int) round($car->price / 100) }})" data-test="loan-mini">
    <h2 id="loan-heading" class="flex items-center gap-2 font-display text-lg font-bold text-zinc-900 dark:text-white"><flux:icon.calculator class="size-5 text-amber-600" /> Loan estimate</h2>
    <div class="mt-4 grid grid-cols-2 gap-3 text-sm">
        <div>
            <label for="lm-deposit" class="mb-1 flex justify-between text-zinc-600 dark:text-zinc-400">Deposit <span x-text="depositPct + '%'"></span></label>
            <input id="lm-deposit" type="range" min="0" max="90" step="5" x-model.number="depositPct" class="w-full accent-brand-600">
        </div>
        <div>
            <label for="lm-term" class="mb-1 flex justify-between text-zinc-600 dark:text-zinc-400">Term <span x-text="months + ' mo'"></span></label>
            <input id="lm-term" type="range" min="12" max="60" step="6" x-model.number="months" class="w-full accent-brand-600">
        </div>
        <div class="col-span-2">
            <label for="lm-rate" class="mb-1 block text-zinc-600 dark:text-zinc-400">Interest rate (% per year)</label>
            <input id="lm-rate" type="number" min="0" max="100" step="0.5" x-model.number="rate"
                   class="h-9 w-full rounded-lg border border-zinc-200 bg-white px-3 shadow-xs focus:ring-2 focus:ring-brand-600 focus:outline-none dark:border-white/10 dark:bg-white/10">
        </div>
    </div>
    <div class="mt-4 rounded-2xl bg-zinc-50 p-4 dark:bg-zinc-800/60">
        <p class="text-xs text-zinc-500">About <span class="font-semibold text-zinc-700 dark:text-zinc-300" x-text="naira(deposit)"></span> down, then</p>
        <p class="font-display text-2xl font-bold text-zinc-900 tabular-nums dark:text-white"><span x-text="naira(monthly)">₦0</span><span class="text-sm font-normal text-zinc-500">/month</span></p>
    </div>
    <p class="mt-3 text-xs text-zinc-500">Estimate only. Lenders set the real rate and fees. AutoSwap doesn't offer loans.</p>
</section>
