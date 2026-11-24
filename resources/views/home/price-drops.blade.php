@if ($priceDrops->isNotEmpty())
    <section class="bg-white py-16 sm:py-20 dark:bg-zinc-900/40" aria-labelledby="drops-heading">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <x-section-heading id="drops-heading" eyebrow="Price drops" title="Recently reduced"
                subtitle="Sellers who've cut their asking price. Old prices are shown struck through." />
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4" data-test="price-drops">
                @foreach ($priceDrops as $car)
                    <x-car-card :car="$car" compact />
                @endforeach
            </div>
        </div>
    </section>
@endif
