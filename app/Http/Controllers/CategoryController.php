<?php

namespace App\Http\Controllers;

use App\Enums\TransactionType;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        $categories = $request->user()
            ->categories()
            ->with('parent', 'children')
            ->when($request->type, function ($query, $type) {
                $query->where('type', $type);
            })
            ->roots()
            ->orderBy('name')
            ->get();

        return view('categories.index', [
            'categories' => $categories,
            'types' => [TransactionType::INCOME, TransactionType::EXPENSE],
        ]);
    }

    public function create(Request $request): View
    {
        $parentCategories = $request->user()
            ->categories()
            ->roots()
            ->active()
            ->orderBy('name')
            ->get();

        return view('categories.create', [
            'types' => [TransactionType::INCOME, TransactionType::EXPENSE],
            'parentCategories' => $parentCategories,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string'],
            'parent_id' => ['nullable', 'exists:categories,id'],
            'color' => ['nullable', 'string', 'max:7'],
            'icon' => ['nullable', 'string', 'max:255'],
            'is_active' => ['boolean'],
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);

        $request->user()->categories()->create($validated);

        return Redirect::route('categories.index')->with('success', 'Categoria criada com sucesso!');
    }

    public function edit(Request $request, Category $category): View
    {
        $this->authorize('update', $category);

        $parentCategories = $request->user()
            ->categories()
            ->roots()
            ->where('id', '!=', $category->id)
            ->active()
            ->orderBy('name')
            ->get();

        return view('categories.edit', [
            'category' => $category,
            'types' => [TransactionType::INCOME, TransactionType::EXPENSE],
            'parentCategories' => $parentCategories,
        ]);
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $this->authorize('update', $category);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string'],
            'parent_id' => ['nullable', 'exists:categories,id'],
            'color' => ['nullable', 'string', 'max:7'],
            'icon' => ['nullable', 'string', 'max:255'],
            'is_active' => ['boolean'],
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);

        $category->update($validated);

        return Redirect::route('categories.index')->with('success', 'Categoria atualizada com sucesso!');
    }

    public function destroy(Category $category): RedirectResponse
    {
        $this->authorize('delete', $category);

        $category->delete();

        return Redirect::route('categories.index')->with('success', 'Categoria excluída com sucesso!');
    }
}
