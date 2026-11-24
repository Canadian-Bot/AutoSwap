<x-layouts.public title="Photo credits" description="Credits for the demo photos used on AutoSwap. Photos from Unsplash, used under the Unsplash License.">
    <section class="border-b border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-900/40">
        <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8 lg:py-16">
            <p class="mb-2 text-xs font-semibold tracking-[0.18em] text-brand-700 uppercase dark:text-brand-400">Thank you, photographers</p>
            <h1 class="font-display text-3xl font-bold tracking-tight text-zinc-900 sm:text-4xl dark:text-white">Photo credits</h1>
            <p class="mt-3 max-w-2xl text-zinc-600 dark:text-zinc-400" data-test="unsplash-license">
                Photos from Unsplash, used under the Unsplash License
                (<a href="https://unsplash.com/license" target="_blank" rel="noopener" class="font-medium text-brand-700 underline-offset-2 hover:underline dark:text-brand-400">https://unsplash.com/license</a>).
                The car photos are demo images: each listing shows a set of photos of one car of its model, not the actual car for sale.
            </p>
        </div>
    </section>

    <div class="mx-auto max-w-7xl space-y-14 px-4 py-12 sm:px-6 lg:px-8">
        @forelse ($groups as $category => $photos)
            <section aria-labelledby="credits-{{ $category }}">
                <h2 id="credits-{{ $category }}" class="font-display text-xl font-bold text-zinc-900 dark:text-white">
                    {{ $labels[$category] ?? Str::headline($category) }}
                    <span class="ml-1 text-sm font-medium text-zinc-500">{{ $category === 'cars' ? $carListings->sum(fn ($l) => $l['photos']->count()) : $photos->count() }}</span>
                </h2>

                @if ($category === 'cars')
                    {{-- One group per listing: its set of photos of the same car --}}
                    <div class="mt-5 space-y-8">
                        @foreach ($carListings as $listing)
                            <div data-test="credit-listing">
                                <h3 class="flex flex-wrap items-baseline gap-x-2 text-base font-semibold text-zinc-900 dark:text-white">
                                    <a href="{{ route('cars.show', $listing['car']) }}" class="hover:text-brand-700 hover:underline dark:hover:text-brand-400">{{ $listing['car']->title }}</a>
                                    <span class="text-xs font-medium text-zinc-500">{{ $listing['photos']->count() }} {{ Str::plural('photo', $listing['photos']->count()) }}@if ($listing['car']->isSold()) · sold @endif</span>
                                </h3>
                                <ul class="mt-3 grid gap-4 sm:grid-cols-2 lg:grid-cols-4" role="list">
                                    @foreach ($listing['photos'] as $photo)
                                        @include('partials.photo-credit-item', ['photo' => $photo])
                                    @endforeach
                                </ul>
                            </div>
                        @endforeach
                    </div>
                @else
                    <ul class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3" role="list">
                        @foreach ($photos as $photo)
                            @include('partials.photo-credit-item', ['photo' => $photo])
                        @endforeach
                    </ul>
                @endif
            </section>
        @empty
            <p class="text-zinc-500">No demo photos are in use right now.</p>
        @endforelse
    </div>
</x-layouts.public>
