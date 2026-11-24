<x-layouts.public :title="$post->title" :description="$post->excerpt">
    @if ($post->coverUrl())
        @push('head')
            <meta property="og:image" content="{{ $post->coverUrl() }}">
        @endpush
    @endif
    <article class="mx-auto max-w-3xl px-4 py-12 sm:px-6 lg:py-16">
        <a href="{{ route('guides.index') }}" class="inline-flex items-center gap-1 text-sm font-medium text-brand-700 hover:text-brand-800 dark:text-brand-400">
            <flux:icon.arrow-left variant="micro" class="size-4" /> All guides
        </a>
        <h1 class="mt-6 font-display text-3xl font-extrabold tracking-tight text-zinc-900 sm:text-4xl dark:text-white">{{ $post->title }}</h1>
        <p class="mt-3 text-sm text-zinc-500">{{ $post->published_at->format('j F Y') }} · {{ $post->readingMinutes() }} min read</p>
        @if ($post->coverUrl())
            <figure class="mt-8" data-test="guide-hero-cover">
                {{-- The article's main image, so it loads eagerly (cards elsewhere are lazy). --}}
                <img src="{{ $post->coverUrl() }}" alt="{{ $post->coverAlt() }}" width="1200" height="750"
                     class="aspect-[16/10] w-full rounded-3xl border border-zinc-200 bg-zinc-100 object-cover dark:border-zinc-800 dark:bg-zinc-900"
                     fetchpriority="high" decoding="async">
                @if ($post->hasCoverCredit())
                    <figcaption class="mt-2 text-right text-zinc-500 dark:text-zinc-400">
                        <x-photo-credit :name="$post->cover_credit_name" :profile="$post->cover_credit_url" :source="$post->cover_source_url" />
                    </figcaption>
                @endif
            </figure>
        @endif
        <p class="mt-6 text-lg text-zinc-600 dark:text-zinc-400">{{ $post->excerpt }}</p>

        <div class="prose-guide mt-8 border-t border-zinc-200 pt-4 dark:border-zinc-800">
            {!! $post->bodyHtml() !!}
        </div>
    </article>

    @if ($more->isNotEmpty())
        <section class="border-t border-zinc-200 bg-white py-14 dark:border-zinc-800 dark:bg-zinc-900/40">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <x-section-heading title="More guides" :href="route('guides.index')" link-label="All guides" />
                <div class="grid gap-6 md:grid-cols-3">
                    @foreach ($more as $p)
                        @include('guides.partials.card', ['post' => $p])
                    @endforeach
                </div>
            </div>
        </section>
    @endif
</x-layouts.public>
