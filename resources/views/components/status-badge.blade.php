@props(['status'])

<x-badge :color="$status->color()" {{ $attributes }}>
    <span class="size-1.5 rounded-full" style="background-color: {{ $status->chartColor() }}"></span>
    {{ $status->label() }}
</x-badge>
