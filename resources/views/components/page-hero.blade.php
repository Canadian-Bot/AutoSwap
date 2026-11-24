@props(['page', 'title', 'subtitle' => null, 'eyebrow' => null])
{{-- Title banner for inner pages. Uses the page's hero slides when there are any, otherwise a styled brand banner. --}}
@php($slides = \App\Models\HeroSlide::showing($page))
<x-hero-slider :page="$page" :slides="$slides" :label="$title" {{ $attributes }}>
    <x-slot:fallback>
        <div class="absolute inset-0 -z-10 bg-gradient-to-br from-brand-800 via-brand-900 to-zinc-950"></div>
        <div class="absolute inset-0 -z-10 bg-road-grid opacity-60 [mask-image:linear-gradient(to_bottom,black,transparent)]"></div>
        <div class="absolute -top-32 -right-24 -z-10 size-96 rounded-full bg-amber-500/20 blur-3xl"></div>
    </x-slot:fallback>

    <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8 {{ $slides->isNotEmpty() ? 'lg:py-24' : 'lg:py-16' }}" data-test="page-hero">
        @if ($eyebrow)
            <p class="mb-3 text-xs font-semibold tracking-[0.18em] text-brand-300 uppercase">{{ $eyebrow }}</p>
        @endif
        <x-hero-caption :slides="$slides" class="max-w-2xl"
                        heading-class="font-display text-3xl font-bold tracking-tight sm:text-4xl lg:text-5xl"
                        sub-class="mt-3 max-w-xl text-lg text-zinc-200">
            <h1 class="font-display text-3xl font-bold tracking-tight sm:text-4xl lg:text-5xl">{{ $title }}</h1>
            @if ($subtitle)
                <p class="mt-3 max-w-xl text-lg text-zinc-200">{{ $subtitle }}</p>
            @endif
        </x-hero-caption>
        {{ $slot }}
    </div>
</x-hero-slider>
