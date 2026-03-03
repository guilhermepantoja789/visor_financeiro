<?php

namespace App\Http\Controllers;

use App\Enums\InvestmentMovementType;
use App\Models\Investment;
use App\Models\InvestmentMovement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class InvestmentMovementController extends Controller
{
    public function store(Request $request, Investment $investment): RedirectResponse
    {
        $this->authorize('update', $investment);

        $validated = $request->validate([
            'type' => 'required|string',
            'amount' => 'required|numeric|min:0.01',
            'quantity' => 'nullable|numeric|min:0',
            'unit_price' => 'nullable|numeric|min:0',
            'date' => 'required|date',
            'notes' => 'nullable|string',
            'account_id' => 'required|exists:accounts,id',
        ]);

        $movement = $investment->movements()->create($validated);

        // Record the transaction for Cash Flow
        $typeEnum = \App\Enums\InvestmentMovementType::from($validated['type']);
        $isWithdrawal = $typeEnum === \App\Enums\InvestmentMovementType::RESGATE;

        $categoryName = $isWithdrawal ? 'Resgate de Investimento' : 'Aporte de Investimento';
        $transactionType = $isWithdrawal ? \App\Enums\TransactionType::INCOME : \App\Enums\TransactionType::EXPENSE;

        $category = $request->user()->categories()->where('name', $categoryName)->first();

        $descriptionLabel = $isWithdrawal ? 'Resgate' : 'Aporte';
        $request->user()->transactions()->create([
            'account_id' => $validated['account_id'],
            'category_id' => $category?->id,
            'type' => $transactionType,
            'description' => $descriptionLabel . ' - ' . $investment->name,
            'amount' => $validated['amount'],
            'date' => $validated['date'],
            'notes' => $validated['notes'],
            'is_recurring' => false,
        ]);

        // Recalculate investment totals
        $investment->recalculateFromMovements();

        return redirect()->route('investments.show', $investment)
            ->with('success', 'Movimentação registrada com sucesso no saldo do seu banco!');
    }

    public function destroy(Investment $investment, InvestmentMovement $movement): RedirectResponse
    {
        $this->authorize('update', $investment);

        $movement->delete();

        $investment->recalculateFromMovements();

        return redirect()->route('investments.show', $investment)
            ->with('success', 'Movimentação excluída!');
    }
}
