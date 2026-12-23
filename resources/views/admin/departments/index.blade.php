<x-layouts.app title="Departments">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Departments</h1>
            <p class="mt-1 text-sm text-slate-500">Departments users can raise tickets with, their heads and ticket categories.</p>
        </div>
        <a href="{{ route('admin.departments.create') }}" class="btn btn-primary"><x-icon name="plus" class="size-4" /> New department</a>
    </div>

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @forelse ($departments as $department)
            <a href="{{ route('admin.departments.edit', $department) }}" class="card group block p-5 transition hover:shadow-md hover:ring-indigo-200">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="font-medium tabular-nums text-xs text-slate-400">{{ $department->code }}</p>
                        <h2 class="mt-0.5 text-base font-semibold text-slate-900 group-hover:text-indigo-600">{{ $department->name }}</h2>
                    </div>
                    @unless ($department->is_active)
                        <x-badge>Inactive</x-badge>
                    @endunless
                </div>
                <p class="mt-2 line-clamp-2 min-h-10 text-sm text-slate-500">{{ $department->description ?: 'No description.' }}</p>
                <div class="mt-4 flex items-center gap-2 text-sm">
                    <x-icon name="user" class="size-4 text-slate-400" />
                    <span class="text-slate-600">Head:</span>
                    <span class="font-medium text-slate-900">{{ $department->heads->pluck('name')->implode(', ') ?: 'Not set' }}</span>
                </div>
                <dl class="mt-4 grid grid-cols-3 gap-2 border-t border-slate-100 pt-4 text-center">
                    <div><dt class="text-xs text-slate-500">Executives</dt><dd class="text-lg font-semibold text-slate-900">{{ $department->executives_count }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Categories</dt><dd class="text-lg font-semibold text-slate-900">{{ $department->categories_count }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Active tickets</dt><dd class="text-lg font-semibold text-slate-900">{{ $department->active_count }}</dd></div>
                </dl>
            </a>
        @empty
            <div class="card md:col-span-2 xl:col-span-3">
                <x-empty-state icon="building" title="No departments yet" description="Create departments like IT, HR and Finance so employees can raise tickets with them." />
            </div>
        @endforelse
    </div>
</x-layouts.app>
