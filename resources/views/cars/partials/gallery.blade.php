@php
    $images = $car->images->map(fn ($img, $n) => [
        'url' => $img->url(),
        'thumb' => $img->thumb_url,
        'alt' => ($img->alt ? "{$img->alt} – " : "{$car->title} – ").'photo '.($n + 1).' of '.$car->images->count(),
        // Demo photos credit the photographer; uploads and drawings have no credit.
        'credit' => $img->hasCredit() ? ['name' => $img->credit_name, 'profile' => $img->credit_url, 'source' => $img->source_url] : null,
    ])->values();
    $firstCredit = $images->first()['credit'] ?? null;
    $anyCredit = $images->contains(fn ($i) => $i['credit'] !== null);
@endphp
@if ($images->isEmpty())
    <div class="overflow-hidden rounded-3xl border border-zinc-200 dark:border-zinc-800" data-test="gallery-placeholder">
        <x-car-placeholder :car="$car" class="aspect-[3/2] w-full" label="Photos coming soon" />
    </div>
@else
    <div x-data="carGallery(@js($images))" class="space-y-3" data-test="gallery">
        {{-- Main image --}}
        <div class="group relative overflow-hidden rounded-3xl border border-zinc-200 bg-zinc-100 focus-visible:ring-4 focus-visible:ring-brand-500/40 focus-visible:outline-none dark:border-zinc-800 dark:bg-zinc-900"
             role="region" aria-roledescription="carousel" aria-label="Photos of {{ $car->title }}" tabindex="0"
             x-on:keydown.arrow-left.prevent="prev()" x-on:keydown.arrow-right.prevent="next()" x-on:keydown.enter.prevent="openLightbox()"
             x-on:touchstart.passive="swipeStart($event)" x-on:touchend.passive="swipeEnd($event)">
            <button type="button" x-on:click="openLightbox()" class="block w-full cursor-zoom-in" aria-label="Open full-screen photo viewer">
                <img src="{{ $images[0]['url'] }}" :src="current.url" alt="{{ $images[0]['alt'] }}" :alt="current.alt"
                     width="1200" height="800" class="aspect-[3/2] w-full object-cover" loading="eager" fetchpriority="high" decoding="async">
            </button>

            @if ($car->isSold())
                <span class="absolute top-4 left-4 rounded-full bg-zinc-900/85 px-3 py-1 text-xs font-bold tracking-wide text-white uppercase">Sold</span>
            @elseif ($car->isReserved())
                <span class="absolute top-4 left-4 rounded-full bg-amber-400 px-3 py-1 text-xs font-bold tracking-wide text-amber-950 uppercase">Reserved</span>
            @endif

            <span class="absolute right-4 bottom-4 rounded-full bg-black/65 px-3 py-1 text-xs font-medium text-white backdrop-blur" aria-live="polite" data-test="image-count">
                <span x-text="index + 1">1</span> / {{ $images->count() }}
            </span>

            @if ($images->count() > 1)
                <button type="button" x-on:click="prev()" aria-label="Previous photo"
                        class="absolute top-1/2 left-3 flex size-10 -translate-y-1/2 items-center justify-center rounded-full bg-white/90 text-zinc-900 shadow-lg transition hover:bg-white focus-visible:ring-2 focus-visible:ring-brand-600 focus-visible:outline-none sm:opacity-0 sm:group-hover:opacity-100 sm:group-focus-within:opacity-100">
                    <flux:icon.chevron-left class="size-5" />
                </button>
                <button type="button" x-on:click="next()" aria-label="Next photo"
                        class="absolute top-1/2 right-3 flex size-10 -translate-y-1/2 items-center justify-center rounded-full bg-white/90 text-zinc-900 shadow-lg transition hover:bg-white focus-visible:ring-2 focus-visible:ring-brand-600 focus-visible:outline-none sm:opacity-0 sm:group-hover:opacity-100 sm:group-focus-within:opacity-100">
                    <flux:icon.chevron-right class="size-5" />
                </button>
            @endif
        </div>

        @if ($anyCredit)
            {{-- Credit for the photo on screen (demo photos only) --}}
            <p class="-mt-1 px-1 text-right text-[11px] text-zinc-500 dark:text-zinc-400" data-test="photo-credit"
               @unless ($firstCredit) style="display: none" @endunless x-show="current.credit">
                Demo photo:
                <a href="{{ $firstCredit['profile'] ?? '#' }}" :href="current.credit?.profile" target="_blank" rel="noopener"
                   class="underline decoration-zinc-300 underline-offset-2 hover:text-zinc-800 dark:decoration-zinc-600 dark:hover:text-zinc-200"
                   x-text="current.credit?.name">{{ $firstCredit['name'] ?? '' }}</a>
                /
                <a href="{{ $firstCredit['source'] ?? '#' }}" :href="current.credit?.source" target="_blank" rel="noopener"
                   class="underline decoration-zinc-300 underline-offset-2 hover:text-zinc-800 dark:decoration-zinc-600 dark:hover:text-zinc-200">Unsplash</a>
            </p>
        @endif

        {{-- Thumbnails --}}
        @if ($images->count() > 1)
            <div class="scrollbar-none flex gap-2 overflow-x-auto pb-1" role="group" aria-label="Choose a photo">
                @foreach ($images as $n => $img)
                    {{-- data-credit-*: the credit line under the main image follows the active photo (carGallery.current.credit) --}}
                    <button type="button" x-on:click="index = {{ $n }}" aria-label="Show photo {{ $n + 1 }} of {{ $images->count() }}"
                            data-test="gallery-thumb" data-index="{{ $n }}"
                            @if ($img['credit']) data-credit-name="{{ $img['credit']['name'] }}" data-credit-profile="{{ $img['credit']['profile'] }}" data-credit-source="{{ $img['credit']['source'] }}" @endif
                            :aria-current="(index === {{ $n }}).toString()"
                            :class="index === {{ $n }} ? 'ring-2 ring-brand-600 dark:ring-brand-400' : 'opacity-70 hover:opacity-100'"
                            class="h-16 w-24 shrink-0 overflow-hidden rounded-xl transition focus-visible:ring-2 focus-visible:ring-brand-600 focus-visible:outline-none sm:h-20 sm:w-28">
                        <img src="{{ $img['thumb'] }}" alt="" width="112" height="75" class="size-full object-cover" loading="lazy" decoding="async">
                    </button>
                @endforeach
            </div>
        @endif

        {{-- Lightbox --}}
        <template x-teleport="body">
            <div x-show="open" x-cloak x-transition.opacity
                 class="fixed inset-0 z-[80] flex flex-col bg-black/95 text-white"
                 role="dialog" aria-modal="true" aria-label="Photo viewer: {{ $car->title }}"
                 x-trap.noscroll.inert="open"
                 x-on:keydown.escape.window="open && closeLightbox()"
                 x-on:keydown.arrow-left.window="open && prev()" x-on:keydown.arrow-right.window="open && next()"
                 x-on:touchstart.passive="swipeStart($event)" x-on:touchend.passive="swipeEnd($event)">
                <div class="flex items-center justify-between px-4 py-3 text-sm">
                    <span class="flex flex-wrap items-baseline gap-x-3">
                        <span data-test="lightbox-count"><span x-text="index + 1"></span> / {{ $images->count() }}</span>
                        @if ($anyCredit)
                            <span class="text-xs text-white/70" x-show="current.credit" data-test="lightbox-credit">
                                Photo: <a :href="current.credit?.profile" target="_blank" rel="noopener" class="underline underline-offset-2 hover:text-white" x-text="current.credit?.name"></a>
                                / <a :href="current.credit?.source" target="_blank" rel="noopener" class="underline underline-offset-2 hover:text-white">Unsplash</a>
                            </span>
                        @endif
                    </span>
                    <button type="button" x-on:click="closeLightbox()" class="flex size-10 items-center justify-center rounded-full hover:bg-white/10 focus-visible:ring-2 focus-visible:ring-white focus-visible:outline-none" aria-label="Close photo viewer">
                        <flux:icon.x-mark class="size-6" />
                    </button>
                </div>
                <div class="relative flex flex-1 items-center justify-center px-4 pb-6">
                    <img :src="current.url" :alt="current.alt" class="max-h-full max-w-full rounded-lg object-contain">
                    @if ($images->count() > 1)
                        <button type="button" x-on:click="prev()" class="absolute left-4 flex size-12 items-center justify-center rounded-full bg-white/10 hover:bg-white/20 focus-visible:ring-2 focus-visible:ring-white focus-visible:outline-none" aria-label="Previous photo">
                            <flux:icon.chevron-left class="size-6" />
                        </button>
                        <button type="button" x-on:click="next()" class="absolute right-4 flex size-12 items-center justify-center rounded-full bg-white/10 hover:bg-white/20 focus-visible:ring-2 focus-visible:ring-white focus-visible:outline-none" aria-label="Next photo">
                            <flux:icon.chevron-right class="size-6" />
                        </button>
                    @endif
                </div>
            </div>
        </template>
    </div>
@endif
