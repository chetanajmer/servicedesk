{{--
    Period (+ department for admins) filter bar with CSV export menu.
    Expects: $period, and optionally $departments, $departmentId, $exports (label => url).
--}}
@php
    $departments ??= collect();
    $departmentId ??= null;
    $exports ??= [];
    $keep = request()->except(['period', 'from', 'to', 'page']);
@endphp

<div class="card mb-6 flex flex-wrap items-end gap-3 p-4">
    <nav class="flex flex-wrap gap-1 rounded-lg bg-slate-100 p-1" aria-label="Reporting period">
        @foreach (\App\Http\Controllers\ReportController::PRESETS as $key => $label)
            @continue($key === 'custom')
            <a href="{{ request()->fullUrlWithQuery(['period' => $key, 'from' => null, 'to' => null]) }}"
               @class([
                   'rounded-md px-3 py-1.5 text-sm font-medium transition',
                   'bg-white text-slate-900 shadow-sm' => $period['preset'] === $key,
                   'text-slate-600 hover:text-slate-900' => $period['preset'] !== $key,
               ])>{{ $label }}</a>
        @endforeach
    </nav>

    <form method="GET" class="flex flex-wrap items-end gap-2">
        @foreach ($keep as $name => $value)
            @if (is_string($value) && $name !== 'department')
                <input type="hidden" name="{{ $name }}" value="{{ $value }}">
            @endif
        @endforeach
        <input type="hidden" name="period" value="custom">
        <x-field label="From" for="from">
            <input id="from" type="date" name="from" value="{{ $period['from']->toDateString() }}" max="{{ now()->toDateString() }}" class="form-input py-1.5">
        </x-field>
        <x-field label="To" for="to">
            <input id="to" type="date" name="to" value="{{ $period['to']->toDateString() }}" max="{{ now()->toDateString() }}" class="form-input py-1.5">
        </x-field>
        @if ($departments->isNotEmpty())
            <x-field label="Department" for="department">
                <select id="department" name="department" class="form-input py-1.5">
                    <option value="">All departments</option>
                    @foreach ($departments as $department)
                        <option value="{{ $department->id }}" @selected($departmentId === $department->id)>{{ $department->name }}</option>
                    @endforeach
                </select>
            </x-field>
        @elseif ($departmentId && request()->has('department'))
            <input type="hidden" name="department" value="{{ $departmentId }}">
        @endif
        <button class="btn btn-secondary py-1.5">Apply</button>
    </form>

    @if ($exports)
        <div class="relative ml-auto" data-dropdown>
            <button type="button" class="btn btn-secondary py-1.5" data-dropdown-toggle>
                <x-icon name="download" class="size-4" /> Export CSV <x-icon name="chevron-down" class="size-4" />
            </button>
            <div class="absolute right-0 z-20 mt-2 hidden w-60 rounded-xl bg-white py-1 shadow-lg ring-1 ring-slate-900/10" data-dropdown-menu>
                @foreach ($exports as $label => $url)
                    <a href="{{ $url }}" class="block px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">{{ $label }}</a>
                @endforeach
            </div>
        </div>
    @endif
</div>
