{{--
    Horizontal bar chart (HTML). One series, one color; value printed at the bar tip.
    rows: [['label' => 'Hardware', 'value' => 4, 'tip' => 'optional|extra lines', 'href' => null], ...]
--}}
@props(['rows', 'color' => '#257de0', 'empty' => 'No data for this period.'])

@php
    $max = max(1, collect($rows)->max('value') ?? 0);
@endphp

@if (collect($rows)->sum('value') === 0)
    <p {{ $attributes->class(['py-6 text-center text-sm text-slate-500']) }}>{{ $empty }}</p>
@else
    <ul {{ $attributes->class(['space-y-2.5']) }}>
        @foreach ($rows as $row)
            @php
                $tag = ! empty($row['href']) ? 'a' : 'div';
                $tip = $row['label'].': '.number_format($row['value']).(! empty($row['tip']) ? '|'.$row['tip'] : '');
            @endphp
            <li>
                <{{ $tag }} @if ($tag === 'a') href="{{ $row['href'] }}" @endif
                    class="group flex items-center gap-3 rounded-md outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                    data-tip="{{ $tip }}" tabindex="0">
                    <span class="w-36 shrink-0 truncate text-sm text-slate-600 group-hover:text-slate-900" title="{{ $row['label'] }}">{{ $row['label'] }}</span>
                    <span class="flex min-w-0 flex-1 items-center gap-2">
                        @if ($row['value'] > 0)
                            <span class="h-3 rounded-r-[4px] transition-opacity group-hover:opacity-80"
                                  style="width: {{ round($row['value'] / $max * 85, 2) }}%; background-color: {{ $row['color'] ?? $color }}"></span>
                        @endif
                        <span class="text-sm font-semibold tabular-nums text-slate-900">{{ number_format($row['value']) }}</span>
                    </span>
                </{{ $tag }}>
            </li>
        @endforeach
    </ul>
@endif
