<?php

namespace App\Http\Controllers;

use App\Models\Budget;
use App\Models\Category;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BudgetController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $now = Carbon::now();
        $year = (int) $request->get('year', $now->year);
        $month = (int) $request->get('month', $now->month);

        $budgets = $user->budgets()
            ->with('category')
            ->forMonth($year, $month)
            ->active()
            ->orderBy('name')
            ->get()
            ->map(function ($budget) {
                $budget->spent = $budget->spentAmount();
                $budget->spentInstallments = $budget->spentInstallmentsAmount();
                $budget->spentRegular = $budget->spent - $budget->spentInstallments;
                $budget->percentage = $budget->usagePercentage();
                $budget->remaining = $budget->remainingAmount();
                $budget->budgetTransactions = $budget->getTransactions();
                return $budget;
            });

        $totalBudget = $budgets->sum('amount');
        $totalSpent = $budgets->sum('spent');
        $totalPercentage = $totalBudget > 0 ? ($totalSpent / $totalBudget) * 100 : 0;

        $months = [
            1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março',
            4 => 'Abril', 5 => 'Maio', 6 => 'Junho',
            7 => 'Julho', 8 => 'Agosto', 9 => 'Setembro',
            10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro',
        ];

        return view('budgets.index', compact(
            'budgets', 'totalBudget', 'totalSpent', 'totalPercentage',
            'year', 'month', 'months',
        ));
    }

    public function create(Request $request): View
    {
        $categories = $request->user()->categories()
            ->where('type', 'expense')
            ->whereNull('parent_id')
            ->active()
            ->with(['children' => fn ($q) => $q->active()->orderBy('name')])
            ->orderBy('name')
            ->get();

        return view('budgets.create', [
            'categories' => $categories,
            'year' => (int) $request->get('year', now()->year),
            'month' => (int) $request->get('month', now()->month),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => 'nullable|exists:categories,id',
            'name' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0.01',
            'year' => 'required|integer|min:2020|max:2099',
            'month' => 'required|integer|min:1|max:12',
        ]);

        $validated['user_id'] = $request->user()->id;
        $validated['is_active'] = true;

        Budget::create($validated);

        return redirect()->route('budgets.index', ['year' => $validated['year'], 'month' => $validated['month']])
            ->with('success', 'Orçamento criado com sucesso!');
    }

    public function edit(Request $request, Budget $budget): View
    {
        $this->authorize('update', $budget);

        $categories = $request->user()->categories()
            ->where('type', 'expense')
            ->whereNull('parent_id')
            ->active()
            ->with(['children' => fn ($q) => $q->active()->orderBy('name')])
            ->orderBy('name')
            ->get();

        return view('budgets.edit', compact('budget', 'categories'));
    }

    public function update(Request $request, Budget $budget): RedirectResponse
    {
        $this->authorize('update', $budget);

        $validated = $request->validate([
            'category_id' => 'nullable|exists:categories,id',
            'name' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0.01',
            'year' => 'required|integer|min:2020|max:2099',
            'month' => 'required|integer|min:1|max:12',
            'is_active' => 'boolean',
        ]);

        $validated['is_active'] = $request->boolean('is_active');

        $budget->update($validated);

        return redirect()->route('budgets.index', ['year' => $validated['year'], 'month' => $validated['month']])
            ->with('success', 'Orçamento atualizado!');
    }

    public function destroy(Budget $budget): RedirectResponse
    {
        $this->authorize('delete', $budget);

        $year = $budget->year;
        $month = $budget->month;

        $budget->delete();

        return redirect()->route('budgets.index', ['year' => $year, 'month' => $month])
            ->with('success', 'Orçamento excluído!');
    }

    /**
     * Copy budgets from one month to another.
     */
    public function copy(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'from_year' => 'required|integer',
            'from_month' => 'required|integer|min:1|max:12',
            'to_year' => 'required|integer',
            'to_month' => 'required|integer|min:1|max:12',
        ]);

        $user = $request->user();

        $sourceBudgets = $user->budgets()
            ->forMonth($validated['from_year'], $validated['from_month'])
            ->get();

        $copied = 0;
        foreach ($sourceBudgets as $budget) {
            $exists = $user->budgets()
                ->where('category_id', $budget->category_id)
                ->forMonth($validated['to_year'], $validated['to_month'])
                ->exists();

            if (!$exists) {
                Budget::create([
                    'user_id' => $user->id,
                    'category_id' => $budget->category_id,
                    'name' => $budget->name,
                    'amount' => $budget->amount,
                    'year' => $validated['to_year'],
                    'month' => $validated['to_month'],
                    'is_active' => true,
                ]);
                $copied++;
            }
        }

        return redirect()->route('budgets.index', ['year' => $validated['to_year'], 'month' => $validated['to_month']])
            ->with('success', "{$copied} orçamento(s) copiado(s)!");
    }
}
