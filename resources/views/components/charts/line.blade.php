{{--
    Multi-series line chart (inline SVG, no library).
    series: [['name' => 'Created', 'color' => '#257de0', 'values' => [..]], ...]
    labels: short x labels; dates: full labels for tooltips and the table view.
--}}
@props(['series', 'labels', 'dates', 'caption' => 'Chart data'])

@php
    $width = 760;
    $height = 240;
    $pad = ['top' => 14, 'right' => 16, 'bottom' => 30, 'left' => 34];
    $plotW = $width - $pad['left'] - $pad['right'];
    $plotH = $height - $pad['top'] - $pad['bottom'];
    $count = count($labels);

    $maxValue = max(1, ...array_merge(...array_map(fn ($s) => $s['values'], $series)));
    $step = collect([1, 2, 5, 10, 20, 25, 50, 100, 200, 250, 500, 1000])->first(fn ($s) => $maxValue / $s <= 4) ?? 1000;
    $yMax = (int) ceil($maxValue / $step) * $step;
    $yTicks = range(0, $yMax, $step);

    $x = fn (int $i) => $pad['left'] + ($count > 1 ? $i * $plotW / ($count - 1) : $plotW / 2);
    $y = fn (float $v) => $pad['top'] + $plotH - ($v / $yMax) * $plotH;

    $labelEvery = max(1, (int) ceil($count / 7));
    $columnW = $count > 1 ? $plotW / ($count - 1) : $plotW;
@endphp

<div {{ $attributes }}>
    {{-- Legend --}}
    <ul class="mb-3 flex flex-wrap items-center gap-x-5 gap-y-1 text-xs text-slate-600">
        @foreach ($series as $s)
            <li class="flex items-center gap-2">
                <span class="h-0.5 w-4 rounded-full" style="background-color: {{ $s['color'] }}"></span>
                {{ $s['name'] }} <span class="font-semibold text-slate-900">{{ number_format(array_sum($s['values'])) }}</span>
            </li>
        @endforeach
    </ul>

    <svg viewBox="0 0 {{ $width }} {{ $height }}" class="block h-auto w-full overflow-visible" role="img" aria-label="{{ $caption }}">
        {{-- Gridlines & y ticks --}}
        @foreach ($yTicks as $tick)
            <line x1="{{ $pad['left'] }}" x2="{{ $width - $pad['right'] }}" y1="{{ $y($tick) }}" y2="{{ $y($tick) }}"
                  stroke="{{ $tick === 0 ? '#c2c2c2' : '#e7e7e7' }}" stroke-width="1" shape-rendering="crispEdges" />
            <text x="{{ $pad['left'] - 8 }}" y="{{ $y($tick) + 4 }}" text-anchor="end" class="fill-slate-500 text-[11px] tabular-nums">{{ $tick }}</text>
        @endforeach

        {{-- X labels --}}
        @foreach ($labels as $i => $label)
            @if ($i % $labelEvery === 0 || $i === $count - 1)
                @if ($i === $count - 1 || $count - 1 - $i >= $labelEvery / 2)
                    <text x="{{ $x($i) }}" y="{{ $height - 8 }}" text-anchor="{{ $i === 0 ? 'start' : ($i === $count - 1 ? 'end' : 'middle') }}" class="fill-slate-500 text-[11px]">{{ $label }}</text>
                @endif
            @endif
        @endforeach

        {{-- Lines --}}
        @foreach ($series as $s)
            <polyline fill="none" stroke="{{ $s['color'] }}" stroke-width="2" stroke-linejoin="round" stroke-linecap="round"
                      points="{{ collect($s['values'])->map(fn ($v, $i) => round($x($i), 1).','.round($y($v), 1))->implode(' ') }}" />
            <circle cx="{{ $x($count - 1) }}" cy="{{ $y(end($s['values'])) }}" r="4" fill="{{ $s['color'] }}" stroke="#fff" stroke-width="2" />
        @endforeach

        {{-- Hover columns: crosshair, markers and tooltip --}}
        @foreach ($labels as $i => $label)
            @php
                $tip = $dates[$i].'|'.collect($series)->map(fn ($s) => $s['name'].': '.$s['values'][$i])->implode('|');
            @endphp
            <g class="group" data-tip="{{ $tip }}">
                <rect x="{{ max($pad['left'], $x($i) - $columnW / 2) }}" y="{{ $pad['top'] }}" width="{{ $columnW }}" height="{{ $plotH }}" fill="transparent" />
                <line x1="{{ $x($i) }}" x2="{{ $x($i) }}" y1="{{ $pad['top'] }}" y2="{{ $pad['top'] + $plotH }}" stroke="#c2c2c2" stroke-width="1" class="pointer-events-none opacity-0 group-hover:opacity-100" />
                @foreach ($series as $s)
                    <circle cx="{{ $x($i) }}" cy="{{ $y($s['values'][$i]) }}" r="4" fill="{{ $s['color'] }}" stroke="#fff" stroke-width="2" class="pointer-events-none opacity-0 group-hover:opacity-100" />
                @endforeach
            </g>
        @endforeach
    </svg>

    <details class="group/table mt-3 text-xs">
        <summary class="cursor-pointer select-none text-slate-500 hover:text-slate-700">View as table</summary>
        <div class="mt-2 max-h-56 overflow-y-auto rounded-lg ring-1 ring-slate-200">
            <table class="min-w-full text-left tabular-nums">
                <caption class="sr-only">{{ $caption }}</caption>
                <thead class="sticky top-0 bg-slate-50 text-slate-500">
                    <tr>
                        <th class="px-3 py-1.5 font-medium">Date</th>
                        @foreach ($series as $s)
                            <th class="px-3 py-1.5 text-right font-medium">{{ $s['name'] }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @foreach (array_reverse(array_keys($labels)) as $i)
                        <tr>
                            <td class="px-3 py-1.5">{{ $dates[$i] }}</td>
                            @foreach ($series as $s)
                                <td class="px-3 py-1.5 text-right">{{ $s['values'][$i] }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </details>
</div>
