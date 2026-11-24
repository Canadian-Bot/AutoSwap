@props([
    'slides',                 // collection of HeroSlide (may be empty)
    'as' => 'h1',             // heading tag for slide headings
    'headingClass' => 'font-display text-4xl leading-[1.05] font-extrabold tracking-tight sm:text-5xl lg:text-6xl',
    'subClass' => 'mt-5 max-w-xl text-lg text-zinc-200',
])
{{--
    Shows the default content (the slot) unless the current slide has its own heading/subheading,
    in which case that slide's text replaces it. Slide buttons are shown under the text.
    Must be used inside the hero-slider component (reads Alpine's `current`).
--}}
@php
    $slides = $slides->values();
    $textIndexes = $slides->keys()->filter(fn ($i) => $slides[$i]->hasText())->values()->all();
    $firstHasText = $slides->isNotEmpty() && $slides->first()->hasText();
@endphp
<div {{ $attributes }}>
    @if ($slides->isEmpty())
        {{ $slot }}
    @else
        <div x-show="! {{ json_encode($textIndexes) }}.includes(current)" @if ($firstHasText) style="display: none" @endif data-test="hero-default-text">
            {{ $slot }}
        </div>

        @foreach ($slides as $i => $slide)
            @if ($slide->hasText())
                <div x-show="current === {{ $i }}" @if ($i !== 0) style="display: none" @endif
                     x-transition:enter="transition-opacity duration-700 motion-reduce:transition-none" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                     data-test="hero-caption">
                    @if ($slide->heading)
                        <{{ $as }} class="{{ $headingClass }} [text-shadow:0_2px_24px_rgb(0_0_0/0.35)]">{{ $slide->heading }}</{{ $as }}>
                    @endif
                    @if ($slide->subheading)
                        <p class="{{ $subClass }} [text-shadow:0_1px_12px_rgb(0_0_0/0.4)]">{{ $slide->subheading }}</p>
                    @endif
                </div>
            @endif
        @endforeach

        @foreach ($slides as $i => $slide)
            @if ($slide->hasButton())
                <div x-show="current === {{ $i }}" @if ($i !== 0) style="display: none" @endif class="mt-6">
                    <a href="{{ $slide->button_url }}"
                       class="inline-flex items-center gap-2 rounded-xl bg-white px-5 py-2.5 text-sm font-semibold text-zinc-900 shadow-lg transition hover:bg-brand-50 focus-visible:ring-4 focus-visible:ring-white/40 focus-visible:outline-none"
                       data-test="hero-button">
                        {{ $slide->button_label }} <flux:icon.arrow-right variant="micro" class="size-4" />
                    </a>
                </div>
            @endif
        @endforeach
    @endif
</div>
