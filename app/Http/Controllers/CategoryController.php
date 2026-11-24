<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use App\Models\ActivityLog;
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

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'item_name' => "Kategori #{$category->code} ({$category->name})",
            'action' => ActivityLog::ACTION_CREATE_CATEGORY,
            'description' => "Menambahkan master kategori baru \"{$category->name}\" dengan kode #{$category->code}.",
        ]);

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

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'item_name' => "Kategori #{$category->code} ({$category->name})",
            'action' => ActivityLog::ACTION_UPDATE_CATEGORY,
            'description' => "Memperbarui master kategori \"{$category->name}\" (#{$category->code}).",
        ]);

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

        ActivityLog::create([
            'user_id' => auth()->id(),
            'item_name' => "Kategori #{$categoryCode} ({$categoryName})",
            'action' => ActivityLog::ACTION_DELETE_CATEGORY,
            'description' => "Menghapus master kategori \"{$categoryName}\" (#{$categoryCode}).",
        ]);

        return redirect()
            ->route('categories.index')
            ->with('status', "Kategori \"{$categoryName}\" berhasil dihapus.");
    }
}
