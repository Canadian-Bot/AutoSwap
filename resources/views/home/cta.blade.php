<section class="py-16 sm:py-24" aria-labelledby="cta-heading">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        @php($photo = \App\Support\DemoPhotos::section('cta'))
        <div class="relative isolate overflow-hidden rounded-[2rem] bg-zinc-950 px-6 py-14 text-center text-white sm:px-16 {{ $photo ? 'sm:py-20' : '' }}" data-test="cta-banner">
            @if ($photo)
                <img src="{{ $photo['url'] }}" alt="" title="Photo: {{ $photo['name'] }} / Unsplash" width="1200" height="750" loading="lazy" decoding="async"
                     class="absolute inset-0 -z-20 size-full object-cover object-[center_35%]">
                {{-- Dark, slightly green-tinted wash so the white heading stays readable --}}
                <div class="absolute inset-0 -z-10 bg-gradient-to-r from-zinc-950/90 via-zinc-950/75 to-brand-950/70"></div>
                <x-photo-credit :name="$photo['name']" :profile="$photo['profile']" :source="$photo['source']" size="text-[10px]" class="absolute right-5 bottom-3 text-white/60" />
            @else
                <div class="absolute inset-0 -z-10 bg-[radial-gradient(circle_at_30%_0%,_var(--color-brand-700),_transparent_55%),radial-gradient(circle_at_80%_100%,_#b45309,_transparent_50%)] opacity-70"></div>
            @endif
            <h2 id="cta-heading" class="mx-auto max-w-2xl font-display text-3xl font-extrabold tracking-tight sm:text-4xl">Your car could be someone's next ride</h2>
            <p class="mx-auto mt-4 max-w-xl text-zinc-300">List for free in minutes. Sell for cash, or open it to swaps and trade up.</p>
            <div class="mt-8 flex flex-col justify-center gap-3 sm:flex-row">
                <a href="{{ route('sell.start') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand-500 px-6 py-3 font-semibold text-brand-950 transition hover:bg-brand-400">
                    <flux:icon.plus variant="mini" class="size-5" /> List your car
                </a>
                <a href="#tools" class="inline-flex items-center justify-center gap-2 rounded-xl border border-white/20 px-6 py-3 font-semibold text-white transition hover:bg-white/10">
                    What's my car worth?
                </a>
            </div>
        </div>
    </div>
</section>
