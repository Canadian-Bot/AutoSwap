{{-- Paystack trust strip + safety tips --}}
<section class="bg-white py-16 sm:py-24 dark:bg-zinc-900/40" aria-labelledby="safety-heading">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="overflow-hidden rounded-3xl bg-zinc-950 text-white ring-1 ring-white/10" data-test="paystack-strip">
            <div class="grid gap-8 p-8 sm:p-10 lg:grid-cols-[1.1fr_2fr] lg:items-center">
                <div>
                    <p class="inline-flex items-center gap-2 rounded-full bg-brand-400/15 px-3 py-1 text-xs font-semibold text-brand-300">
                        <flux:icon.lock-closed variant="micro" class="size-3.5" /> Secure payments by Paystack
                    </p>
                    <h2 class="mt-4 font-display text-2xl font-bold sm:text-3xl">Reserve it before someone else does</h2>
                </div>
                <dl class="grid gap-6 sm:grid-cols-3">
                    <div>
                        <dt class="flex items-center gap-2 font-semibold"><flux:icon.bookmark variant="mini" class="size-5 text-brand-400" /> Deposit to reserve</dt>
                        <dd class="mt-2 text-sm text-zinc-400">Pay {{ (int) config('paystack.deposit_percent', 10) }}% of the price and the car is marked <em>reserved</em> for you, so nobody else can buy it while you arrange inspection.</dd>
                    </div>
                    <div>
                        <dt class="flex items-center gap-2 font-semibold"><flux:icon.banknotes variant="mini" class="size-5 text-brand-400" /> Pay in naira</dt>
                        <dd class="mt-2 text-sm text-zinc-400">Card, bank transfer or USSD, processed by Paystack. Pay in full once you're happy and the car is marked sold.</dd>
                    </div>
                    <div>
                        <dt class="flex items-center gap-2 font-semibold"><flux:icon.shield-check variant="mini" class="size-5 text-brand-400" /> Verified, not assumed</dt>
                        <dd class="mt-2 text-sm text-zinc-400">Every payment is confirmed with Paystack on our server before a car is reserved or sold.</dd>
                    </div>
                </dl>
            </div>
        </div>

        <div class="mt-16">
            <x-section-heading id="safety-heading" eyebrow="Stay safe" title="Safety tips for every deal" :href="route('guides.index')" link-label="Read our guides" />
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4" data-test="safety-tips">
                @foreach ([
                    ['eye', 'Inspect in daylight', 'Meet in a busy public place and bring a mechanic you trust. Never buy on photos alone.'],
                    ['document-text', 'Check the papers', 'The VIN on the papers must match the dashboard and door pillar. For Tokunbo, verify the customs duty papers.'],
                    ['lock-closed', 'Pay through AutoSwap', 'Use Paystack checkout so there\'s a record. Avoid cash, and avoid accounts not in the seller\'s name.'],
                    ['chat-bubble-left-right', 'Keep chats on-platform', 'Message sellers inside AutoSwap. Be wary of anyone rushing you or asking to "pay for port clearing".'],
                ] as [$icon, $title, $body])
                    <div class="rounded-2xl border border-zinc-200 bg-zinc-50 p-6 dark:border-zinc-800 dark:bg-zinc-900">
                        <flux:icon :icon="$icon" class="size-7 text-brand-700 dark:text-brand-400" />
                        <h3 class="mt-4 font-semibold text-zinc-900 dark:text-white">{{ $title }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-zinc-600 dark:text-zinc-400">{{ $body }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>
