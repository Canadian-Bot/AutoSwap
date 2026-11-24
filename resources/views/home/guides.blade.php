@if ($posts->isNotEmpty())
    <section class="bg-white py-16 sm:py-24 dark:bg-zinc-900/40" aria-labelledby="guides-heading">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <x-section-heading id="guides-heading" eyebrow="Buying guides" title="Buy smarter, sell faster" :href="route('guides.index')" link-label="All guides" />
            <div class="grid gap-6 md:grid-cols-3" data-test="guides">
                @foreach ($posts as $post)
                    @include('guides.partials.card', ['post' => $post])
                @endforeach
            </div>
        </div>
    </section>
@endif
