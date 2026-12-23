<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Department;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function store(Request $request, Department $department): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('categories')->where('department_id', $department->id)],
        ]);

        $department->categories()->create($data);

        return back()->with('success', "Category \"{$data['name']}\" added.");
    }

    /**
     * Toggle a category on or off (inactive categories are hidden from the new ticket form).
     */
    public function update(Category $category): RedirectResponse
    {
        $category->update(['is_active' => ! $category->is_active]);

        return back()->with('success', "Category \"{$category->name}\" ".($category->is_active ? 'enabled.' : 'disabled.'));
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->tickets()->exists()) {
            return back()->with('error', 'This category is used by tickets. Disable it instead.');
        }

        $category->delete();

        return back()->with('success', 'Category deleted.');
    }
}
