@props(['name', 'checked' => false, 'label', 'description' => null])

<label class="flex cursor-pointer items-start justify-between gap-6 py-3">
    <span class="min-w-0">
        <span class="block text-sm font-medium text-slate-900">{{ $label }}</span>
        @if ($description)
            <span class="mt-0.5 block text-xs text-slate-500">{{ $description }}</span>
        @endif
    </span>
    <span class="relative mt-0.5 inline-flex shrink-0">
        <input type="hidden" name="{{ $name }}" value="0">
        <input type="checkbox" name="{{ $name }}" value="1" @checked($checked) class="peer sr-only" {{ $attributes }}>
        <span class="h-6 w-11 rounded-full bg-slate-200 transition peer-checked:bg-indigo-600 peer-focus-visible:ring-2 peer-focus-visible:ring-indigo-500 peer-focus-visible:ring-offset-2"></span>
        <span class="pointer-events-none absolute left-0.5 top-0.5 size-5 rounded-full bg-white shadow ring-1 ring-slate-900/5 transition peer-checked:translate-x-5"></span>
    </span>
</label>
