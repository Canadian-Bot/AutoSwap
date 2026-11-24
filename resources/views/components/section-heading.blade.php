@props(['eyebrow' => null, 'title', 'subtitle' => null, 'href' => null, 'linkLabel' => 'View all', 'id' => null])
<div {{ $attributes->class('mb-8 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between') }}>
    <div class="max-w-2xl">
        @if ($eyebrow)
            <p class="mb-2 text-xs font-semibold tracking-[0.18em] text-brand-700 uppercase dark:text-brand-400">{{ $eyebrow }}</p>
        @endif
        <h2 @if ($id) id="{{ $id }}" @endif class="font-display text-2xl font-bold tracking-tight text-zinc-900 sm:text-3xl dark:text-white">{{ $title }}</h2>
        @if ($subtitle)
            <p class="mt-2 text-zinc-600 dark:text-zinc-400">{{ $subtitle }}</p>
        @endif
    </div>
    @if ($href)
        <a href="{{ $href }}" class="group inline-flex shrink-0 items-center gap-1.5 text-sm font-semibold text-brand-700 hover:text-brand-800 dark:text-brand-400 dark:hover:text-brand-300">
            {{ $linkLabel }}
            <flux:icon.arrow-right variant="micro" class="size-4 transition group-hover:translate-x-0.5" />
        </a>
    @endif
</div>
