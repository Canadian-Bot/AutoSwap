{{--
    Action modals for signed-in buyers. Offers and swaps POST to OfferController.
    Payments still show "coming soon" until Paystack integration is complete.
--}}

{{-- Contact seller --}}
<flux:modal name="contact-seller" class="w-full max-w-md" data-test="modal-contact" :data-car-slug="$car->slug">
    <div class="space-y-5 text-center">
        <svg class="mx-auto size-10 text-brand-600 dark:text-brand-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"></path></svg>
        <flux:heading size="lg">Message the seller</flux:heading>
        <flux:subheading>Start a conversation about this {{ $car->title }}.</flux:subheading>
        <div class="flex justify-center gap-2">
            <flux:modal.close><flux:button variant="ghost">Cancel</flux:button></flux:modal.close>
            <a href="{{ route('cars.messages.show', $car) }}" class="flux:button variant="primary" icon="arrow-right">Open chat</a>
        </div>
    </div>
</flux:modal>

{{-- Make an offer --}}
<flux:modal name="make-offer" class="w-full max-w-md" data-test="modal-offer" :data-car-slug="$car->slug">
    <form x-data="offerForm({{ $car->price }})" x-on:submit.prevent="submit()" class="space-y-5" novalidate>
        <div>
            <flux:heading size="lg">Make an offer</flux:heading>
            <flux:subheading>Asking price <x-naira :kobo="$car->price" class="font-semibold" />. The seller can accept, reject or reply.</flux:subheading>
        </div>

        <div>
            <label for="offer-amount" class="mb-2 block text-sm font-medium text-zinc-800 dark:text-white">Your offer</label>
            <div class="relative">
                <span class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-zinc-500">₦</span>
                <input id="offer-amount" type="text" inputmode="numeric" autocomplete="off" x-model="amount" x-mask:dynamic="$money($input, '.', ',', 0)"
                       placeholder="{{ number_format($car->price / 100) }}" aria-describedby="offer-amount-help offer-amount-error" :aria-invalid="(!! errors.amount).toString()"
                       class="h-11 w-full rounded-lg border border-zinc-200 bg-white pr-3 pl-8 text-base tabular-nums shadow-xs focus:ring-2 focus:ring-brand-600 focus:outline-none dark:border-white/10 dark:bg-white/10"
                       x-bind:disabled="submitting">
            </div>
            <p id="offer-amount-help" class="mt-1.5 text-xs text-zinc-500" x-show="naira > 0" x-text="percentLabel"></p>
            <p id="offer-amount-error" class="mt-1.5 text-sm text-red-600 dark:text-red-400" x-show="errors.amount" x-text="errors.amount" role="alert"></p>
        </div>

        <div>
            <label for="offer-message" class="mb-2 block text-sm font-medium text-zinc-800 dark:text-white">Message <span class="font-normal text-zinc-500">(optional)</span></label>
            <textarea id="offer-message" x-model="message" rows="3" maxlength="1000" placeholder="e.g. I can pay the balance this week after inspection."
                      class="w-full rounded-lg border border-zinc-200 bg-white p-3 text-sm shadow-xs focus:ring-2 focus:ring-brand-600 focus:outline-none dark:border-white/10 dark:bg-white/10"
                      :disabled="submitting"></textarea>
        </div>

        <div class="flex justify-end gap-2">
            <flux:modal.close><flux:button variant="ghost">Cancel</flux:button></flux:modal.close>
            <flux:button type="submit" variant="primary" icon="paper-airplane">
                <span x-show="!submitting">Send offer</span>
                <span x-show="submitting" class="flex items-center gap-2"><svg class="animate-spin h-4 w-4" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" fill="none"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg> Sending...</span>
            </flux:button>
        </div>
    </form>
</flux:modal>

{{-- Propose a swap --}}
@if ($car->open_to_swap)
    <flux:modal name="propose-swap" class="w-full max-w-lg" data-test="modal-swap" :data-car-slug="$car->slug">
        @if ($swapOptions->isEmpty())
            <div class="space-y-4 text-center" data-test="swap-no-listings">
                <flux:icon.arrows-right-left class="mx-auto size-10 text-zinc-400" />
                <flux:heading size="lg">List a car first</flux:heading>
                <flux:subheading>To propose a swap, you offer one of your own active listings. You don't have any yet.</flux:subheading>
                <div class="flex justify-center gap-2">
                    <flux:modal.close><flux:button variant="ghost">Close</flux:button></flux:modal.close>
                    <flux:button href="{{ route('sell.start') }}" variant="primary" icon="plus">List your car</flux:button>
                </div>
            </div>
        @else
            <form x-data="swapForm({{ $car->price }}, @js($car->title), @js($swapOptions))" x-on:submit.prevent="submit()" class="space-y-5" novalidate>
                <div>
                    <flux:heading size="lg">Propose a swap</flux:heading>
                    <flux:subheading>Offer one of your cars for this {{ $car->title }} (<x-naira :kobo="$car->price" />), with a cash top-up if needed.</flux:subheading>
                </div>

                <fieldset>
                    <legend class="mb-2 text-sm font-medium text-zinc-800 dark:text-white">Your car</legend>
                    <div class="max-h-56 space-y-2 overflow-y-auto" data-test="swap-options">
                        @foreach ($swapOptions as $opt)
                            <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-zinc-200 p-2.5 has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50 dark:border-zinc-700 dark:has-[:checked]:border-brand-400 dark:has-[:checked]:bg-brand-400/10">
                                <input type="radio" name="swap-car" value="{{ $opt['id'] }}" x-model.number="selected" class="accent-brand-600" :disabled="submitting">
                                <span class="block h-10 w-14 shrink-0 overflow-hidden rounded-lg bg-zinc-100 dark:bg-zinc-800">
                                    @if ($opt['cover'])<img src="{{ $opt['cover'] }}" alt="" class="size-full object-cover">@endif
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-sm font-medium text-zinc-900 dark:text-white">{{ $opt['title'] }}</span>
                                    <span class="block text-xs text-zinc-500">{{ $opt['estimated'] ? 'Est. value' : 'Your asking price' }} ~{{ \App\Support\Naira::format($opt['value']) }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    <p class="mt-1.5 text-sm text-red-600 dark:text-red-400" x-show="errors.car" x-text="errors.car" role="alert"></p>
                </fieldset>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="swap-topup" class="mb-2 block text-sm font-medium text-zinc-800 dark:text-white">Cash top-up</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-zinc-500">₦</span>
                            <input id="swap-topup" type="text" inputmode="numeric" autocomplete="off" x-model="topup" x-mask:dynamic="$money($input, '.', ',', 0)" placeholder="0"
                                   class="h-10 w-full rounded-lg border border-zinc-200 bg-white pr-3 pl-8 text-sm tabular-nums shadow-xs focus:ring-2 focus:ring-brand-600 focus:outline-none dark:border-white/10 dark:bg-white/10"
                                   :disabled="submitting">
                        </div>
                        <button type="button" x-show="suggested && suggested.amount > 0" x-on:click="useSuggested()" class="mt-1.5 text-xs font-medium text-brand-700 underline dark:text-brand-400" :disabled="submitting">
                            Use estimate: <span x-text="suggested ? naira(suggested.amount) : ''"></span>
                        </button>
                    </div>
                    <fieldset>
                        <legend class="mb-2 text-sm font-medium text-zinc-800 dark:text-white">Who pays the top-up?</legend>
                        <div class="inline-flex w-full rounded-lg bg-zinc-100 p-1 dark:bg-zinc-800" role="radiogroup">
                            <label class="flex-1 cursor-pointer rounded-md px-3 py-1.5 text-center text-sm has-[:checked]:bg-white has-[:checked]:font-semibold has-[:checked]:shadow-sm dark:has-[:checked]:bg-zinc-950">
                                <input type="radio" value="buyer_pays" x-model="direction" class="sr-only" x-bind:disabled="submitting"> I pay
                            </label>
                            <label class="flex-1 cursor-pointer rounded-md px-3 py-1.5 text-center text-sm has-[:checked]:bg-white has-[:checked]:font-semibold has-[:checked]:shadow-sm dark:has-[:checked]:bg-zinc-950">
                                <input type="radio" value="seller_pays" x-model="direction" class="sr-only" x-bind:disabled="submitting"> Seller pays
                            </label>
                        </div>
                    </fieldset>
                </div>

                <div class="rounded-xl bg-zinc-50 p-4 text-sm text-zinc-700 dark:bg-zinc-800/60 dark:text-zinc-300" aria-live="polite" data-test="swap-summary">
                    <p class="text-xs font-semibold tracking-wider text-zinc-500 uppercase">Summary</p>
                    <p class="mt-1" x-text="summary"></p>
                    <p class="mt-1 text-xs text-zinc-500">Values are estimates from AutoSwap listings.</p>
                </div>

                <div>
                    <label for="swap-message" class="mb-2 block text-sm font-medium text-zinc-800 dark:text-white">Message <span class="font-normal text-zinc-500">(optional)</span></label>
                    <textarea id="swap-message" x-model="message" rows="2" maxlength="1000"
                              class="w-full rounded-lg border border-zinc-200 bg-white p-3 text-sm shadow-xs focus:ring-2 focus:ring-brand-600 focus:outline-none dark:border-white/10 dark:bg-white/10"
                              x-bind:disabled="submitting"></textarea>
                </div>

                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Cancel</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary" icon="arrows-right-left">
                        <span x-show="!submitting">Send swap proposal</span>
                        <span x-show="submitting" class="flex items-center gap-2"><svg class="animate-spin h-4 w-4" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" fill="none"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg> Sending...</span>
                    </flux:button>
                </div>
            </form>
        @endif
    </flux:modal>
@endif

{{-- Pay deposit / Buy now --}}
@unless ($car->isReserved())
    @foreach ([
        ['pay-deposit', 'Pay a deposit', $depositAmount, "Pay {$depositPercent}% now and the car is reserved for you while you arrange inspection and the balance.", 'deposit'],
        ['buy-now', 'Buy now', $car->price, 'Pay the full price. The car is marked sold to you once Paystack confirms the payment.', 'full'],
    ] as [$name, $heading, $amount, $explain, $type])
        <flux:modal :name="$name" class="w-full max-w-md" data-test="modal-{{ $name }}" :data-car-slug="$car->slug">
            <div x-data="payForm('{{ $type }}')" class="space-y-5">
                <div>
                    <flux:heading size="lg">{{ $heading }}</flux:heading>
                    <flux:subheading>{{ $car->title }}</flux:subheading>
                </div>
                <div class="rounded-2xl bg-zinc-950 p-5 text-white">
                    <p class="text-xs tracking-wider text-zinc-400 uppercase">{{ $type === 'deposit' ? "Deposit ({$depositPercent}%)" : 'Full price' }}</p>
                    <x-naira :kobo="$amount" class="mt-1 block font-display text-3xl font-bold" />
                    @if ($type === 'deposit')
                        <p class="mt-1 text-xs text-zinc-400">Balance later: <x-naira :kobo="$car->price - $amount" /></p>
                    @endif
                </div>
                <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ $explain }}</p>
                <p class="flex items-center gap-2 text-sm font-medium text-zinc-700 dark:text-zinc-300"><flux:icon.lock-closed variant="mini" class="size-4 text-brand-600" /> Secure payment by Paystack · card, bank transfer or USSD</p>
                @unless ($paymentsConfigured)
                    <p class="rounded-lg bg-amber-50 p-3 text-xs text-amber-900 dark:bg-amber-400/10 dark:text-amber-200">Payments are not configured yet on this site.</p>
                @endunless
                <label class="flex items-start gap-2 text-sm text-zinc-600 dark:text-zinc-400">
                    <input type="checkbox" x-model="agree" class="mt-0.5 accent-brand-600"> I've read the safety tips and I'm paying for this specific car.
                </label>
                <p class="text-sm text-red-600 dark:text-red-400" x-show="error" x-text="error" role="alert"></p>
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Cancel</flux:button></flux:modal.close>
                    <flux:button variant="primary" icon="lock-closed" x-on:click="submit('{{ $name }}')">Continue to payment</flux:button>
                </div>
            </div>
        </flux:modal>
    @endforeach
@endunless
