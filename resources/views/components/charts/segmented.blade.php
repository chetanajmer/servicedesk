{{--
    Tall segmented bar: one whole split into parts, share printed inside blocks wide enough,
    legend (names + counts) below in block order.
    parts: [['label' => 'Open', 'value' => 3, 'color' => '#257de0', 'ink' => '#fff', 'href' => null], ...]
--}}
@props(['parts', 'empty' => 'No tickets yet.'])

@php
    $total = collect($parts)->sum('value');
@endphp

<div {{ $attributes }}>
    @if ($total === 0)
        <p class="py-6 text-center text-sm text-slate-500">{{ $empty }}</p>
    @else
        <div class="flex h-7 w-full gap-[2px]" role="img"
             aria-label="{{ collect($parts)->filter(fn ($p) => $p['value'] > 0)->map(fn ($p) => $p['label'].' '.$p['value'].' ('.round($p['value'] / $total * 100).'%)')->implode(', ') }}">
            @foreach ($parts as $part)
                @continue($part['value'] === 0)
                @php($share = round($part['value'] / $total * 100))
                <div class="flex min-w-1 items-center overflow-hidden rounded-[4px] px-2 text-xs font-semibold tabular-nums transition-opacity hover:opacity-85"
                     style="flex: {{ $part['value'] }} 1 0; background-color: {{ $part['color'] }}; color: {{ $part['ink'] ?? '#fff' }}"
                     data-tip="{{ $part['label'] }}|{{ number_format($part['value']) }} tickets · {{ $share }}%">
                    @if ($share >= 12)
                        {{ $share }}%
                    @endif
                </div>
            @endforeach
        </div>

        <ul class="mt-4 grid grid-cols-2 gap-x-4 gap-y-2 text-sm">
            @foreach ($parts as $part)
                <li>
                    @if (! empty($part['href']))
                        <a href="{{ $part['href'] }}" class="flex items-center gap-2 rounded text-slate-600 hover:text-slate-900">
                    @else
                        <span class="flex items-center gap-2 text-slate-600">
                    @endif
                        <span class="size-2.5 shrink-0 rounded-sm" style="background-color: {{ $part['color'] }}"></span>
                        <span class="flex-1 truncate">{{ $part['label'] }}</span>
                        <span class="font-semibold tabular-nums text-slate-900">{{ number_format($part['value']) }}</span>
                    @if (! empty($part['href']))
                        </a>
                    @else
                        </span>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
</div>
