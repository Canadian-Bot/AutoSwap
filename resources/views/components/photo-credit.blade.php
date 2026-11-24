@props(['name', 'profile' => null, 'source' => null, 'prefix' => 'Photo:', 'size' => 'text-[11px]'])
{{-- Tiny "Photo: Name / Unsplash" credit for the demo Unsplash photos. --}}
<span {{ $attributes->class($size.' leading-tight') }} data-test="photo-credit">
    {{ $prefix }}
    @if ($profile)
        <a href="{{ $profile }}" target="_blank" rel="noopener" class="underline-offset-2 hover:underline">{{ $name }}</a>
    @else
        {{ $name }}
    @endif
    /
    @if ($source)
        <a href="{{ $source }}" target="_blank" rel="noopener" class="underline-offset-2 hover:underline">Unsplash</a>
    @else
        Unsplash
    @endif
</span>
