<section class="py-16 sm:py-20" aria-labelledby="latest-heading">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <x-section-heading id="latest-heading" eyebrow="Just listed" title="Latest cars" :href="route('cars.index')" link-label="Browse all cars" />
        @if ($latest->isEmpty())
            <div class="rounded-3xl border border-dashed border-zinc-300 p-12 text-center dark:border-zinc-700">
                <p class="text-zinc-600 dark:text-zinc-400">No cars are listed yet. Be the first!</p>
            </div>
        @else
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4" data-test="latest">
                @foreach ($latest as $car)
                    <x-car-card :car="$car" />
                @endforeach
            </div>
        @endif
    </div>
</section>
