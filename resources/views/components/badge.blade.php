@props(['color' => 'bg-slate-50 text-slate-700 ring-slate-600/20'])

<span {{ $attributes->class(['inline-flex items-center gap-1.5 whitespace-nowrap rounded-md px-2 py-0.5 text-xs font-medium ring-1 ring-inset', $color]) }}>
    {{ $slot }}
</span>
