{{-- One credited photo on /photo-credits. $photo: file, alt, photographer_name, photographer_profile, unsplash_page --}}
<li class="flex gap-4 rounded-2xl border border-zinc-200 bg-white p-3 dark:border-zinc-800 dark:bg-zinc-900" data-test="credit-item">
    <a href="{{ \App\Support\DemoPhotos::url($photo['file']) }}" target="_blank" rel="noopener" class="shrink-0" aria-label="Open the full photo: {{ $photo['alt'] }}">
        <img src="{{ \App\Support\DemoPhotos::thumbUrl($photo['file']) }}" alt="" width="128" height="85" loading="lazy" decoding="async"
             class="h-[5.25rem] w-32 rounded-xl bg-zinc-100 object-cover dark:bg-zinc-800">
    </a>
    <div class="min-w-0 text-sm">
        <p class="font-medium text-zinc-900 dark:text-white">{{ $photo['alt'] }}</p>
        <p class="mt-1 text-zinc-600 dark:text-zinc-400">
            by <a href="{{ $photo['photographer_profile'] }}" target="_blank" rel="noopener" class="font-medium text-brand-700 underline-offset-2 hover:underline dark:text-brand-400">{{ $photo['photographer_name'] }}</a>
            on <a href="{{ $photo['unsplash_page'] }}" target="_blank" rel="noopener" class="underline-offset-2 hover:underline">Unsplash</a>
        </p>
    </div>
</li>
