<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    public function index()
    {
        $categories = Category::withCount('products')
            ->orderBy('name')
            ->paginate(25);

        return view('categories.index', compact('categories'));
    }

    public function store(Request $request)
    {
        Gate::authorize('is-owner');

        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:categories,name',
            'is_active' => 'sometimes|boolean',
        ]);

        Category::create([
            'name' => trim($validated['name']),
            'slug' => Str::slug($validated['name']),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', 'Category created successfully.');
    }

    public function update(Request $request, Category $category)
    {
        Gate::authorize('is-owner');

        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:categories,name,' . $category->id,
            'is_active' => 'sometimes|boolean',
        ]);

        $category->update([
            'name' => trim($validated['name']),
            'slug' => Str::slug($validated['name']),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', 'Category updated successfully.');
    }

    public function destroy(Category $category)
    {
        Gate::authorize('is-owner');

        if ($category->products()->exists()) {
            return back()->with('error', 'Cannot delete a category that has linked products.');
        }

        $category->delete();

        return back()->with('success', 'Category deleted.');
    }
}