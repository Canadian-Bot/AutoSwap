@if ($testimonials->isNotEmpty())
    <section class="py-16 sm:py-24" aria-labelledby="testimonials-heading" data-test="testimonials"
             x-data="{ scroll(dir) { $refs.track.scrollBy({ left: dir * ($refs.track.clientWidth * 0.8), behavior: 'smooth' }) } }">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="mb-8 flex items-end justify-between gap-4">
                <div>
                    <p class="mb-2 text-xs font-semibold tracking-[0.18em] text-brand-700 uppercase dark:text-brand-400">Testimonials</p>
                    <h2 id="testimonials-heading" class="font-display text-2xl font-bold tracking-tight text-zinc-900 sm:text-3xl dark:text-white">Buyers, sellers and swappers</h2>
                </div>
                <div class="flex gap-2">
                    <button type="button" x-on:click="scroll(-1)" class="flex size-10 items-center justify-center rounded-full border border-zinc-300 text-zinc-700 hover:bg-zinc-100 dark:border-zinc-700 dark:text-zinc-300 dark:hover:bg-zinc-800" aria-label="Previous testimonials">
                        <flux:icon.chevron-left variant="mini" class="size-5" />
                    </button>
                    <button type="button" x-on:click="scroll(1)" class="flex size-10 items-center justify-center rounded-full border border-zinc-300 text-zinc-700 hover:bg-zinc-100 dark:border-zinc-700 dark:text-zinc-300 dark:hover:bg-zinc-800" aria-label="Next testimonials">
                        <flux:icon.chevron-right variant="mini" class="size-5" />
                    </button>
                </div>
            </div>

            <div x-ref="track" class="scrollbar-none -mx-4 flex snap-x snap-mandatory gap-5 overflow-x-auto px-4 pb-2">
                @foreach ($testimonials as $t)
                    <figure class="flex w-[85%] shrink-0 snap-start flex-col rounded-3xl border border-zinc-200 bg-white p-7 sm:w-[48%] lg:w-[32%] dark:border-zinc-800 dark:bg-zinc-900">
                        <div class="flex gap-0.5 text-amber-400" aria-label="{{ $t->rating }} out of 5 stars">
                            @for ($i = 1; $i <= 5; $i++)
                                <flux:icon.star variant="mini" class="size-4 {{ $i <= $t->rating ? '' : 'text-zinc-300 dark:text-zinc-700' }}" />
                            @endfor
                        </div>
                        <blockquote class="mt-4 flex-1 text-zinc-700 dark:text-zinc-300">“{{ $t->quote }}”</blockquote>
                        <figcaption class="mt-6 flex items-center gap-3">
                            <span class="flex size-10 items-center justify-center rounded-full bg-zinc-100 text-sm font-bold text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">{{ $t->initials() }}</span>
                            <span>
                                <span class="block text-sm font-semibold text-zinc-900 dark:text-white">{{ $t->name }}</span>
                                <span class="block text-xs text-zinc-500">{{ ucfirst($t->role) }} · {{ $t->city }}</span>
                            </span>
                        </figcaption>
                    </figure>
                @endforeach
            </div>
        </div>
    </section>
@endif
