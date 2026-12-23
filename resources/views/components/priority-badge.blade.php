@props(['priority'])

<x-badge :color="$priority->color()" {{ $attributes }}>
    @if ($priority === \App\Enums\TicketPriority::Critical)
        <x-icon name="exclamation" class="size-3.5" />
    @endif
    {{ $priority->label() }}
</x-badge>
