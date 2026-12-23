{{-- Tiny trend line for stat tiles: de-emphasis gray with the latest point in the accent. --}}
@props(['values', 'accent' => '#4f46e5'])

@php
    $w = 96;
    $h = 32;
    $n = count($values);
    $max = max(1, ...$values);
    $px = fn (int $i) => $n > 1 ? 2 + $i * ($w - 4) / ($n - 1) : $w / 2;
    $py = fn ($v) => $h - 3 - ($v / $max) * ($h - 6);
@endphp

@if ($n > 1)
    <svg viewBox="0 0 {{ $w }} {{ $h }}" width="{{ $w }}" height="{{ $h }}" aria-hidden="true" {{ $attributes }}>
        <polyline fill="none" stroke="#cbd5e1" stroke-width="2" stroke-linejoin="round" stroke-linecap="round"
                  points="{{ collect($values)->map(fn ($v, $i) => round($px($i), 1).','.round($py($v), 1))->implode(' ') }}" />
        <circle cx="{{ $px($n - 1) }}" cy="{{ $py(end($values)) }}" r="3" fill="{{ $accent }}" stroke="#fff" stroke-width="1.5" />
    </svg>
@endif
