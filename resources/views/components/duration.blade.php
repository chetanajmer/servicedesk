{{-- Human duration from minutes: 45m · 3h 20m · 2.4 days · — --}}
@props(['minutes'])

@php
    $text = match (true) {
        $minutes === null => '—',
        $minutes < 60 => round($minutes).'m',
        $minutes < 60 * 24 => floor($minutes / 60).'h '.str_pad((string) round(fmod($minutes, 60)), 2, '0', STR_PAD_LEFT).'m',
        default => round($minutes / 1440, 1).' days',
    };
@endphp

<span {{ $attributes->class(['tabular-nums', 'text-slate-400' => $minutes === null]) }}>{{ $text }}</span>
