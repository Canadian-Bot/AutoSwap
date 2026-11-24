@php([$from, $to] = \App\Support\CarCoverSvg::palette($post->slug))
<article class="group relative flex flex-col overflow-hidden rounded-3xl border border-zinc-200 bg-white transition hover:-translate-y-1 hover:shadow-xl dark:border-zinc-800 dark:bg-zinc-900">
    <div class="relative aspect-[16/9] overflow-hidden bg-zinc-100 dark:bg-zinc-800">
        @if ($post->coverUrl())
            @php($thumb = $post->coverThumbUrl())
            <img src="{{ $thumb ?? $post->coverUrl() }}"
                 @if ($thumb) srcset="{{ $thumb }} 400w, {{ $post->coverUrl() }} 1200w" sizes="(min-width: 1024px) 400px, (min-width: 768px) 33vw, 100vw" @endif
                 alt="{{ $post->coverAlt() }}" width="400" height="225" loading="lazy" decoding="async"
                 class="size-full object-cover transition duration-500 group-hover:scale-105" data-test="guide-cover"
                 @if ($post->hasCoverCredit()) title="Photo: {{ $post->cover_credit_name }} / Unsplash" @endif>
        @else
            <div class="flex size-full items-end p-5" style="background: linear-gradient(135deg, {{ $from }}, {{ $to }})">
                <div class="absolute inset-0 bg-road-grid opacity-60"></div>
                <flux:icon.book-open class="relative size-10 text-white/80" />
            </div>
        @endif
    </div>
    <div class="flex flex-1 flex-col p-6">
        <p class="text-xs text-zinc-500">{{ $post->published_at->format('j M Y') }} · {{ $post->readingMinutes() }} min read</p>
        <h3 class="mt-2 font-display text-lg leading-snug font-bold text-zinc-900 group-hover:text-brand-700 dark:text-white dark:group-hover:text-brand-400">
            <a href="{{ route('guides.show', $post) }}" class="after:absolute after:inset-0">{{ $post->title }}</a>
        </h3>
        <p class="mt-2 line-clamp-3 text-sm text-zinc-600 dark:text-zinc-400">{{ $post->excerpt }}</p>
    </div>
</article>
