{{--
    KPI tile: label · value · optional delta (vs previous period) · optional sparkline.
    upIsGood: true (green when up), false (red when up), null (neutral delta).
--}}
@props([
    'label', 'value', 'icon' => 'ticket', 'tone' => 'indigo', 'href' => null, 'hint' => null,
    'delta' => null, 'upIsGood' => null, 'deltaLabel' => 'vs previous period', 'spark' => null,
])

@php
    $tones = [
        'indigo' => 'bg-indigo-50 text-indigo-600',
        'amber' => 'bg-amber-50 text-amber-600',
        'red' => 'bg-red-50 text-red-600',
        'emerald' => 'bg-emerald-50 text-emerald-600',
        'sky' => 'bg-sky-50 text-sky-600',
        'slate' => 'bg-slate-100 text-slate-600',
    ];
    $tag = $href ? 'a' : 'div';

    $deltaClass = 'text-slate-500';
    if ($delta !== null && $delta !== 0 && $upIsGood !== null) {
        $deltaClass = ($delta > 0) === $upIsGood ? 'text-[#006c10]' : 'text-red-600';
    }
@endphp

<{{ $tag }} @if ($href) href="{{ $href }}" @endif
    {{ $attributes->class(['group relative flex flex-col justify-between gap-3 rounded-xl bg-white p-5 shadow-sm ring-1 ring-slate-900/5 transition', 'hover:shadow-md hover:ring-indigo-200' => $href]) }}>
    <div class="flex items-center justify-between gap-3">
        <p class="text-sm font-medium text-slate-500">{{ $label }}</p>
        <span class="flex size-8 items-center justify-center rounded-lg {{ $tones[$tone] ?? $tones['indigo'] }}">
            <x-icon :name="$icon" class="size-4.5" />
        </span>
    </div>

    <div class="flex items-end justify-between gap-3">
        <div class="min-w-0">
            <p class="text-3xl font-semibold tracking-tight text-slate-900">{{ is_numeric($value) ? number_format($value) : $value }}</p>
            @if ($delta !== null)
                <p class="mt-1 flex items-center gap-1 text-xs">
                    <span class="inline-flex items-center gap-0.5 font-semibold {{ $deltaClass }}">
                        @if ($delta > 0)
                            <svg class="size-3" viewBox="0 0 12 12" fill="currentColor" aria-hidden="true"><path d="M6 2 10.5 8h-9z" /></svg>
                        @elseif ($delta < 0)
                            <svg class="size-3" viewBox="0 0 12 12" fill="currentColor" aria-hidden="true"><path d="M6 10 1.5 4h9z" /></svg>
                        @endif
                        {{ $delta > 0 ? '+' : '' }}{{ number_format($delta) }}
                    </span>
                    <span class="text-slate-400">{{ $deltaLabel }}</span>
                </p>
            @elseif ($hint)
                <p class="mt-1 text-xs text-slate-400">{{ $hint }}</p>
            @endif
        </div>
        @if ($spark)
            <x-charts.sparkline :values="$spark" class="shrink-0" />
        @endif
    </div>
</{{ $tag }}>
