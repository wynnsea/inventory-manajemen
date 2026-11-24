<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CategoryController extends Controller
{
    /**
     * Display master categories with their item and restock counts.
     */
    public function index(): View
    {
        return view('categories.index', [
            'categories' => Category::query()
                ->withCount(['items', 'itemsNeedingRestock'])
                ->orderBy('code')
                ->get(),
        ]);
    }

    /**
     * Store a newly created master category in storage.
     */
    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        $validated = $request->safe()->only(['code', 'name', 'description']);
        $validated['code'] = strtoupper($validated['code']);

        $category = Category::create($validated);

        return redirect()
            ->route('categories.index')
            ->with('status', "Kategori \"{$category->name}\" ({$category->code}) berhasil ditambahkan.");
    }

    /**
     * Update the specified master category in storage.
     */
    public function update(UpdateCategoryRequest $request, Category $category): RedirectResponse
    {
        $validated = $request->safe()->only(['code', 'name', 'description']);
        $validated['code'] = strtoupper($validated['code']);

        $category->update($validated);

        return redirect()
            ->route('categories.index')
            ->with('status', "Kategori \"{$category->name}\" ({$category->code}) berhasil diperbarui.");
    }

    /**
     * Remove the specified master category from storage.
     */
    public function destroy(Category $category): RedirectResponse
    {
        $categoryName = $category->name;
        $categoryCode = $category->code;
        $category->delete();

        return redirect()
            ->route('categories.index')
            ->with('status', "Kategori \"{$categoryName}\" berhasil dihapus.");
    }
}
