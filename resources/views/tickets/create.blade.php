@php
    $categoryMap = $departments->mapWithKeys(fn ($d) => [$d->id => $d->categories->map->only(['id', 'name'])->values()]);
    $selectedDepartment = old('department_id', request('department', $departments->first()?->id));
@endphp

<x-layouts.app title="New Ticket">
    <div class="mb-6">
        <a href="{{ url()->previous() === url()->current() ? route('dashboard') : url()->previous() }}" class="inline-flex items-center gap-1 text-sm text-slate-500 hover:text-slate-700"><x-icon name="chevron-left" class="size-4" /> Back</a>
        <h1 class="mt-2 text-2xl font-semibold tracking-tight text-slate-900">Raise a new ticket</h1>
        <p class="mt-1 text-sm text-slate-500">Tell us what's wrong. The head of the department you choose will assign it to the right person.</p>
    </div>

    <form method="POST" action="{{ route('tickets.store') }}" enctype="multipart/form-data" class="grid gap-6 lg:grid-cols-3">
        @csrf

        <div class="space-y-6 lg:col-span-2">
            <section class="card p-6">
                <h2 class="card-title">1. Which department do you need help from? <span class="text-red-500">*</span></h2>
                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    @foreach ($departments as $department)
                        <label class="relative flex cursor-pointer gap-3 rounded-lg p-4 ring-1 ring-slate-200 transition hover:ring-indigo-300 has-[:checked]:bg-indigo-50/50 has-[:checked]:ring-2 has-[:checked]:ring-indigo-600">
                            <input type="radio" name="department_id" value="{{ $department->id }}" class="mt-0.5 size-4 border-slate-300 text-indigo-600 focus:ring-indigo-600" @checked((int) $selectedDepartment === $department->id) required>
                            <span>
                                <span class="block text-sm font-semibold text-slate-900">{{ $department->name }}</span>
                                <span class="mt-0.5 block text-xs text-slate-500">{{ $department->description ?: 'Requests for the '.$department->name.' team' }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('department_id') <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
            </section>

            <section class="card space-y-5 p-6">
                <h2 class="card-title">2. Describe the issue</h2>

                <x-field label="Category" name="category_id" for="category_id" hint="Helps the team route your ticket faster.">
                    <select id="category_id" name="category_id" class="form-input"
                            data-category-select data-department-field="department_id"
                            data-categories='@json($categoryMap)' data-selected="{{ old('category_id') }}"></select>
                </x-field>

                <x-field label="Subject" name="subject" required>
                    <input id="subject" name="subject" value="{{ old('subject') }}" maxlength="150" required class="form-input" placeholder="e.g. Laptop won't connect to office Wi-Fi">
                </x-field>

                <x-field label="Description" name="description" required hint="Include what you were doing, any error messages, and what you've already tried.">
                    <textarea id="description" name="description" rows="8" required class="form-input" placeholder="Steps to reproduce, error messages, asset tag / system name, when it started…">{{ old('description') }}</textarea>
                </x-field>

                <x-field label="Attachments" name="attachments.*" hint="Screenshots, logs or documents — up to 5 files, 10 MB each.">
                    <label class="flex cursor-pointer flex-col items-center justify-center rounded-lg border-2 border-dashed border-slate-200 px-6 py-6 text-center hover:border-indigo-300">
                        <x-icon name="paperclip" class="size-6 text-slate-400" />
                        <span class="mt-2 text-sm font-medium text-indigo-600">Choose files</span>
                        <span class="text-xs text-slate-500">PNG, JPG, PDF, DOCX, XLSX, TXT, ZIP</span>
                        <input type="file" name="attachments[]" multiple class="sr-only" data-file-input="#file-list">
                    </label>
                    <ul id="file-list" class="mt-2 space-y-1 text-xs text-slate-600"></ul>
                </x-field>
            </section>
        </div>

        <aside class="space-y-6">
            <section class="card p-6">
                <h2 class="card-title">3. How urgent is it? <span class="text-red-500">*</span></h2>
                <div class="mt-4 space-y-2">
                    @foreach (\App\Enums\TicketPriority::cases() as $priority)
                        <label class="flex cursor-pointer gap-3 rounded-lg p-3 ring-1 ring-slate-200 hover:ring-indigo-300 has-[:checked]:bg-indigo-50/50 has-[:checked]:ring-2 has-[:checked]:ring-indigo-600">
                            <input type="radio" name="priority" value="{{ $priority->value }}" class="mt-0.5 size-4 border-slate-300 text-indigo-600" @checked(old('priority', 'medium') === $priority->value)>
                            <span>
                                <x-priority-badge :priority="$priority" />
                                <span class="mt-1 block text-xs text-slate-500">{{ $priority->description() }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
            </section>

            <section class="card p-6">
                <div class="flex items-center gap-3">
                    <x-avatar :user="auth()->user()" size="size-10 text-sm" />
                    <div>
                        <p class="text-sm font-medium text-slate-900">{{ auth()->user()->name }}</p>
                        <p class="text-xs text-slate-500">{{ auth()->user()->email }}</p>
                    </div>
                </div>
                <p class="mt-4 text-xs text-slate-500">You'll get email and in-app updates whenever your ticket is assigned, replied to, or resolved.</p>
                <button type="submit" class="btn btn-primary mt-5 w-full py-2.5">Submit ticket</button>
            </section>
        </aside>
    </form>
</x-layouts.app>
