{{--
    A paid ad slot. Renders nothing when no campaign is running for this placement.
    <x-ad-slot placement="browse_top" :context="['make' => 'Toyota']" variant="banner|card" />
--}}
@props(['placement', 'context' => [], 'variant' => 'banner', 'wrap' => null])

@php
    $ad = app(\App\Services\AdServer::class)->pick($placement, $context);
@endphp

@if ($ad)
    {{-- Optional wrapper (e.g. page container) rendered only when there is an ad, so empty slots leave no gap. --}}
    @if ($wrap) <div class="{{ $wrap }}"> @endif
    <aside {{ $attributes->class([
            'relative overflow-hidden rounded-2xl border border-amber-200/70 bg-gradient-to-br from-amber-50 to-white dark:border-amber-400/20 dark:from-amber-400/10 dark:to-zinc-900',
            'flex flex-col sm:flex-row sm:items-center' => $variant === 'banner',
            'flex flex-col' => $variant === 'card',
        ]) }}
        aria-label="Sponsored" data-test="ad-{{ $placement }}" data-ad="{{ $ad->id }}">
        @if ($ad->getImageUrl())
            <img src="{{ $ad->getImageUrl() }}" alt="" loading="lazy"
                 class="{{ $variant === 'banner' ? 'h-32 w-full object-cover sm:h-full sm:w-48' : 'aspect-[16/9] w-full object-cover' }}">
        @endif
        <div class="flex min-w-0 flex-1 flex-col gap-1 p-4 {{ $variant === 'banner' ? 'sm:flex-row sm:items-center sm:gap-4' : '' }}">
            <div class="min-w-0 flex-1">
                <p class="text-[11px] font-semibold tracking-wider text-amber-700 uppercase dark:text-amber-400">Sponsored</p>
                <p class="mt-0.5 font-display font-semibold text-zinc-900 dark:text-white">{{ $ad->title }}</p>
                @if ($ad->description)
                    <p class="mt-0.5 line-clamp-2 text-sm text-zinc-600 dark:text-zinc-400">{{ $ad->description }}</p>
                @endif
            </div>
            <a href="{{ route('ads.click', $ad) }}" target="_blank" rel="sponsored noopener"
               class="mt-2 inline-flex shrink-0 items-center justify-center gap-1 rounded-lg bg-zinc-900 px-4 py-2 text-sm font-semibold text-white hover:bg-zinc-700 sm:mt-0 dark:bg-white dark:text-zinc-900 dark:hover:bg-zinc-200">
                Learn more
                <flux:icon.arrow-up-right variant="micro" class="size-4" />
            </a>
        </div>
    </aside>
    @if ($wrap) </div> @endif
@endif
