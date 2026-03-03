<?php

namespace App\Http\Controllers;

use App\Enums\InvestmentType;
use App\Models\Investment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\View\View;

class InvestmentController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $query = $user->investments()->withCount('movements');

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('category')) {
            $typesInCategory = collect(InvestmentType::cases())
                ->filter(fn ($t) => $t->category() === $request->category)
                ->pluck('value');
            $query->whereIn('type', $typesInCategory);
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->status === 'active');
        }

        $investments = $query->orderByDesc('current_amount')->get();

        // KPIs
        $totalInvested = $investments->sum('invested_amount');
        $totalCurrent = $investments->sum('current_amount');
        $totalProfit = $totalCurrent - $totalInvested;
        $profitPercentage = $totalInvested > 0 ? ($totalProfit / $totalInvested) * 100 : 0;

        // Group by category for summary
        $byCategory = $investments->groupBy(fn ($inv) => $inv->type->category())->map(function ($group) {
            return [
                'total_invested' => $group->sum('invested_amount'),
                'total_current' => $group->sum('current_amount'),
                'count' => $group->count(),
            ];
        });

        $types = InvestmentType::cases();
        $categories = collect(InvestmentType::cases())->map(fn ($t) => $t->category())->unique()->values();

        return view('investments.index', compact(
            'investments', 'totalInvested', 'totalCurrent', 'totalProfit',
            'profitPercentage', 'byCategory', 'types', 'categories',
        ));
    }

    public function create(Request $request): View
    {
        return view('investments.create', [
            'types' => InvestmentType::cases(),
            'accounts' => $request->user()->accounts()->active()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|string',
            'institution' => 'nullable|string|max:255',
            'ticker' => 'nullable|string|max:20',
            'invested_amount' => 'required|numeric|min:0.01',
            'current_amount' => 'nullable|numeric|min:0',
            'annual_yield_rate' => 'nullable|numeric|min:0|max:100',
            'yield_index' => 'nullable|string|in:CDI,SELIC,IPCA,PREFIXADO',
            'yield_rate' => 'nullable|numeric|min:0|max:999',
            'start_date' => 'nullable|date',
            'maturity_date' => 'nullable|date',
            'is_active' => 'boolean',
            'notes' => 'nullable|string',
            'account_id' => 'required|exists:accounts,id',
        ]);

        $accountId = $validated['account_id'];
        unset($validated['account_id']); // Not in fillable

        $validated['user_id'] = $request->user()->id;
        $validated['current_amount'] = $validated['current_amount'] ?? $validated['invested_amount'];
        $validated['is_active'] = $request->boolean('is_active');

        // We create it with 0 initially to let recalculateFromMovements do its job later if we want. 
        // But let's keep it as passed, the movement will justify it.
        $investment = Investment::create($validated);

        // Auto-create initial APORTE movement for cash flow
        if ($investment->invested_amount > 0) {
            $movementDate = $investment->start_date ?? now();
            
            $investment->movements()->create([
                'type' => \App\Enums\InvestmentMovementType::APORTE->value,
                'amount' => $investment->invested_amount,
                'date' => $movementDate,
                'notes' => 'Aporte inicial automático',
            ]);

            // And debit the bank account
            $category = $request->user()->categories()->where('name', 'Aporte de Investimento')->first();

            $request->user()->transactions()->create([
                'account_id' => $accountId,
                'category_id' => $category?->id,
                'type' => \App\Enums\TransactionType::EXPENSE,
                'description' => 'Aporte Inicial - ' . $investment->name,
                'amount' => $investment->invested_amount,
                'date' => $movementDate->toDateString(),
                'notes' => 'Débito referente à criação do investimento',
                'is_recurring' => false,
            ]);
        }

        return redirect()->route('investments.index')
            ->with('success', 'Investimento criado e saldo debitado com sucesso!');
    }

    public function show(Request $request, Investment $investment): View
    {
        $this->authorize('view', $investment);

        $investment->load(['movements' => fn ($q) => $q->orderByDesc('date')->orderByDesc('id')]);

        $movementTypes = \App\Enums\InvestmentMovementType::cases();
        $accounts = $request->user()->accounts()->active()->orderBy('name')->get();

        return view('investments.show', compact('investment', 'movementTypes', 'accounts'));
    }

    public function edit(Investment $investment): View
    {
        $this->authorize('update', $investment);

        return view('investments.edit', [
            'investment' => $investment,
            'types' => InvestmentType::cases(),
        ]);
    }

    public function update(Request $request, Investment $investment): RedirectResponse
    {
        $this->authorize('update', $investment);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|string',
            'institution' => 'nullable|string|max:255',
            'ticker' => 'nullable|string|max:20',
            'invested_amount' => 'sometimes|numeric|min:0',
            'current_amount' => 'nullable|numeric|min:0',
            'annual_yield_rate' => 'nullable|numeric|min:0|max:100',
            'yield_index' => 'nullable|string|in:CDI,SELIC,IPCA,PREFIXADO',
            'yield_rate' => 'nullable|numeric|min:0|max:999',
            'start_date' => 'nullable|date',
            'maturity_date' => 'nullable|date',
            'is_active' => 'boolean',
            'notes' => 'nullable|string',
        ]);

        $validated['is_active'] = $request->boolean('is_active');

        $investment->update($validated);

        return redirect()->route('investments.index')
            ->with('success', 'Investimento atualizado!');
    }

    public function destroy(Investment $investment): RedirectResponse
    {
        $this->authorize('delete', $investment);

        $investment->delete();

        return redirect()->route('investments.index')
            ->with('success', 'Investimento excluído!');
    }

    public function updateYields(): RedirectResponse
    {
        // Chama o comando do artisan programaticamente
        Artisan::call('investments:update-yields');

        // Pega o output (opcional, mas bom pra debug)
        // $output = Artisan::output();

        return redirect()->route('investments.index')
            ->with('success', 'Rendimentos atualizados com sucesso!');
    }
}
