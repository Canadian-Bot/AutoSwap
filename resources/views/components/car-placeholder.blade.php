@props(['car' => null, 'label' => null])
@php
    [$from, $to] = \App\Support\CarCoverSvg::palette($car ? $car->make.$car->model : ($label ?? 'car'));
@endphp
{{-- Rendered when a car has no uploaded images --}}
<div {{ $attributes->class('relative flex items-center justify-center overflow-hidden') }}
     style="background: linear-gradient(135deg, {{ $from }}, {{ $to }});">
    <div class="absolute inset-0 bg-road-grid opacity-60"></div>
    <svg viewBox="0 0 1000 360" class="relative w-3/4 text-white/90" aria-hidden="true">
        <path fill="currentColor" d="M30 250c0-38 20-62 60-70l120-22c40-50 95-88 180-92 95-4 170 30 230 92l110 18c40 7 60 30 60 62v24c0 14-10 22-24 22h-48a78 78 0 0 0-152 0H234a78 78 0 0 0-152 0H54c-14 0-24-8-24-22z"/>
        <circle cx="158" cy="296" r="54" fill="#111827"/><circle cx="654" cy="296" r="54" fill="#111827"/>
    </svg>
    @if ($label)
        <span class="absolute bottom-3 left-4 text-sm font-semibold text-white/90">{{ $label }}</span>
    @endif
</div>
