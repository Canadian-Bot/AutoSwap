@if ($featured->isNotEmpty())
    <section class="bg-white py-16 sm:py-20 dark:bg-zinc-900/40" aria-labelledby="featured-heading">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <x-section-heading id="featured-heading" eyebrow="Featured" title="Hand-picked cars this week"
                subtitle="Standout listings from sellers across Nigeria." :href="route('cars.index')" />
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3" data-test="featured">
                @foreach ($featured as $car)
                    <x-car-card :car="$car" />
                @endforeach
            </div>
        </div>
    </section>
@endif
