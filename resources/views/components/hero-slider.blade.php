@props([
    'page',               // App\Enums\HeroPage value, e.g. "home"
    'slides' => null,     // optional pre-loaded collection (otherwise loaded here)
    'label' => 'Highlights',
    'interval' => null,   // autoplay interval in seconds (defaults to config autoswap.hero_interval)
])
@php
    /** @var \Illuminate\Support\Collection<int, \App\Models\HeroSlide> $slides */
    $slides = ($slides ?? \App\Models\HeroSlide::showing($page))->values();
    $count = $slides->count();
    // Clamp to 3–15 seconds; default 6.
    $seconds = max(3, min(15, (int) ($interval ?? config('autoswap.hero_interval', 6))));
@endphp

{{-- Alpine state (window.autoswapHeroSlider) lives in resources/js/alpine-components.js (Vite bundle), so it also works after wire:navigate. --}}
<section {{ $attributes->class('relative isolate overflow-hidden bg-zinc-950 text-white') }}
         aria-label="{{ $label }}" data-hero-page="{{ $page }}"
         @if ($count)
             x-data="autoswapHeroSlider({{ $count }}, {{ $seconds * 1000 }})"
             aria-roledescription="carousel"
             data-autoplay="{{ $count > 1 ? 'true' : 'false' }}" data-interval="{{ $seconds }}"
             x-on:pointerenter="pointerEnter($event)" x-on:pointerleave="pointerLeave($event)"
             x-on:touchstart.passive="swipeStart($event)" x-on:touchend.passive="swipeEnd($event)"
         @endif>

    @if ($count)
        {{-- Background slides (crossfade) --}}
        <div class="absolute inset-0 -z-10">
            @foreach ($slides as $i => $slide)
                <div role="group" aria-roledescription="slide"
                     aria-label="Slide {{ $i + 1 }} of {{ $count }}: {{ $slide->label() }}"
                     class="absolute inset-0 transition-opacity duration-1000 ease-in-out motion-reduce:transition-none"
                     style="opacity: {{ $i === 0 ? 1 : 0 }}"
                     :style="{ opacity: current === {{ $i }} ? 1 : 0 }"
                     @if ($i !== 0) aria-hidden="true" @endif
                     :aria-hidden="(current !== {{ $i }}).toString()"
                     data-test="hero-slide" data-slide-id="{{ $slide->id }}">
                    @if ($i === 0)
                        <img src="{{ $slide->url() }}" alt="" class="size-full object-cover" loading="eager" fetchpriority="high" decoding="async">
                    @else
                        {{-- Hidden slides sit in the viewport (opacity 0), so native lazy loading would fetch them at once.
                             Load them after the page has finished loading, or as soon as they are shown. --}}
                        <img data-src="{{ $slide->url() }}" alt="" class="size-full object-cover" decoding="async"
                             x-init="const load = () => { if (! $el.getAttribute('src')) $el.src = $el.dataset.src };
                                     document.readyState === 'complete' ? setTimeout(load, 2000) : window.addEventListener('load', () => setTimeout(load, 2000), { once: true })"
                             x-effect="if (current === {{ $i }} && ! $el.getAttribute('src')) $el.src = $el.dataset.src">
                        <noscript><img src="{{ $slide->url() }}" alt="" class="size-full object-cover"></noscript>
                    @endif
                    <div class="absolute inset-0 bg-black" style="opacity: {{ min($slide->overlay, \App\Models\HeroSlide::MAX_OVERLAY) / 100 }}"></div>
                </div>
            @endforeach
            {{-- Fixed scrims so text stays readable even on bright images with a light overlay --}}
            <div class="absolute inset-0 bg-gradient-to-r from-black/55 via-black/20 to-transparent"></div>
            <div class="absolute inset-x-0 bottom-0 h-2/5 bg-gradient-to-t from-black/50 to-transparent"></div>
        </div>

        @if ($slides->contains(fn ($slide) => $slide->hasCredit()))
            {{-- Photo credit for the slide on screen --}}
            <div class="absolute right-3 bottom-2 z-20 text-[10px] leading-tight text-white/55 sm:right-6" data-test="hero-credit">
                @foreach ($slides as $i => $slide)
                    @if ($slide->hasCredit())
                        <p @if ($i !== 0) style="display: none" @endif x-show="current === {{ $i }}">
                            Photo:
                            <a href="{{ $slide->credit_url }}" target="_blank" rel="noopener" class="transition hover:text-white hover:underline">{{ $slide->credit_name }}</a>
                            /
                            <a href="{{ $slide->source_url }}" target="_blank" rel="noopener" class="transition hover:text-white hover:underline">Unsplash</a>
                        </p>
                    @endif
                @endforeach
            </div>
        @endif

        @if ($count > 1)
            <div class="absolute top-4 right-4 z-20 flex items-center gap-1 rounded-full bg-black/40 p-1 ring-1 ring-white/15 backdrop-blur sm:right-6" data-test="hero-controls">
                <button type="button" x-on:click="prev()" class="flex size-8 items-center justify-center rounded-full text-white/90 hover:bg-white/15 focus-visible:ring-2 focus-visible:ring-white focus-visible:outline-none" aria-label="Previous slide">
                    <flux:icon.chevron-left variant="mini" class="size-5" />
                </button>
                <div class="flex items-center gap-1.5 px-1">
                    @foreach ($slides as $i => $slide)
                        <button type="button" x-on:click="show({{ $i }})"
                                class="h-2 rounded-full transition-all hover:opacity-100 focus-visible:ring-2 focus-visible:ring-white focus-visible:outline-none"
                                style="width: {{ $i === 0 ? '1.25rem' : '0.5rem' }}; background: rgb(255 255 255 / {{ $i === 0 ? '1' : '0.5' }})"
                                :style="{ width: current === {{ $i }} ? '1.25rem' : '0.5rem', background: current === {{ $i }} ? 'rgb(255 255 255 / 1)' : 'rgb(255 255 255 / 0.5)' }"
                                :aria-current="current === {{ $i }} ? 'true' : 'false'"
                                aria-label="Go to slide {{ $i + 1 }}"></button>
                    @endforeach
                </div>
                <button type="button" x-on:click="next()" class="flex size-8 items-center justify-center rounded-full text-white/90 hover:bg-white/15 focus-visible:ring-2 focus-visible:ring-white focus-visible:outline-none" aria-label="Next slide">
                    <flux:icon.chevron-right variant="mini" class="size-5" />
                </button>
                <button type="button" x-on:click="toggle()" class="flex size-8 items-center justify-center rounded-full text-white/90 hover:bg-white/15 focus-visible:ring-2 focus-visible:ring-white focus-visible:outline-none"
                        :aria-label="paused ? 'Play slideshow' : 'Pause slideshow'" aria-label="Pause slideshow"
                        :aria-pressed="paused.toString()" aria-pressed="false" data-test="hero-pause">
                    <flux:icon.pause variant="mini" class="size-4" x-show="!paused" />
                    <flux:icon.play variant="mini" class="size-4" x-show="paused" x-cloak />
                </button>
            </div>
        @endif
    @elseif (isset($fallback))
        {{ $fallback }}
    @else
        {{-- Default AutoSwap hero backdrop (used when the page has no active slides) --}}
        <div class="absolute inset-0 -z-10 bg-[radial-gradient(ellipse_at_top_right,_var(--color-brand-700)_0%,_transparent_55%),radial-gradient(ellipse_at_bottom_left,_#78350f_0%,_transparent_45%)] opacity-70"></div>
        <div class="absolute inset-0 -z-10 bg-road-grid [mask-image:linear-gradient(to_bottom,black,transparent)]"></div>
    @endif

    {{ $slot }}
</section>
