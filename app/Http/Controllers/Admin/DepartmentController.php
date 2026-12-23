<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDepartmentRequest;
use App\Models\Department;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DepartmentController extends Controller
{
    public function index(): View
    {
        return view('admin.departments.index', [
            'departments' => Department::query()
                ->with('heads')
                ->withCount(['executives', 'categories', 'tickets'])
                ->withCount(['tickets as active_count' => fn (Builder $q) => $q->active()])
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.departments.form', ['department' => new Department(['is_active' => true])]);
    }

    public function store(StoreDepartmentRequest $request): RedirectResponse
    {
        $department = Department::create($request->validated());

        return redirect()->route('admin.departments.edit', $department)
            ->with('success', "Department {$department->name} created. Add its ticket categories below.");
    }

    public function edit(Department $department): View
    {
        $department->load(['categories' => fn ($q) => $q->withCount('tickets')->orderBy('name'), 'users' => fn ($q) => $q->orderBy('role')->orderBy('name')]);

        return view('admin.departments.form', ['department' => $department]);
    }

    public function update(StoreDepartmentRequest $request, Department $department): RedirectResponse
    {
        $department->update($request->validated());

        return back()->with('success', 'Department updated.');
    }

    public function destroy(Department $department): RedirectResponse
    {
        if ($department->tickets()->exists()) {
            return back()->with('error', 'This department has tickets and cannot be deleted. Deactivate it instead.');
        }

        $department->delete();

        return redirect()->route('admin.departments.index')->with('success', 'Department deleted.');
    }
}
