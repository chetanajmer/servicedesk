@php
    $types = [
        'success' => ['bg-emerald-50 text-emerald-800 ring-emerald-600/20', 'check-circle'],
        'error' => ['bg-red-50 text-red-800 ring-red-600/20', 'exclamation'],
        'info' => ['bg-sky-50 text-sky-800 ring-sky-600/20', 'info'],
    ];
@endphp

@foreach ($types as $type => [$classes, $icon])
    @if (session($type))
        <div class="mb-6 flex items-start gap-3 rounded-lg px-4 py-3 text-sm ring-1 ring-inset {{ $classes }}" data-dismissible>
            <x-icon :name="$icon" class="mt-0.5" />
            <p class="flex-1">{{ session($type) }}</p>
            <button type="button" class="opacity-60 hover:opacity-100" data-dismiss aria-label="Dismiss">
                <x-icon name="x" class="size-4" />
            </button>
        </div>
    @endif
@endforeach

@if ($errors->any())
    <div class="mb-6 flex items-start gap-3 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-800 ring-1 ring-inset ring-red-600/20">
        <x-icon name="exclamation" class="mt-0.5" />
        <div>
            <p class="font-medium">Please fix the following:</p>
            <ul class="mt-1 list-disc space-y-0.5 pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif
