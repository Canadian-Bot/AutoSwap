@props(['kobo' => 0, 'compact' => false])
<span {{ $attributes->class('tabular-nums') }}>{{ $compact ? \App\Support\Naira::compact((int) $kobo) : \App\Support\Naira::format((int) $kobo) }}</span>
