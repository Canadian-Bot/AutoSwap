<x-layouts.public title="Buying guides" description="Practical guides to buying, selling and swapping cars in Nigeria.">
    <x-page-hero page="guides" eyebrow="Guides" title="Buy smarter, sell faster"
                 subtitle="Practical, Nigeria-specific advice on inspections, paperwork, swapping and staying safe." />

    <section class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
        @if ($posts->isEmpty())
            <p class="text-zinc-500">No guides published yet.</p>
        @else
            <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($posts as $post)
                    @include('guides.partials.card', ['post' => $post])
                @endforeach
            </div>
            <div class="mt-10">{{ $posts->links() }}</div>
        @endif
    </section>
</x-layouts.public>
