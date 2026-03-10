<?php

namespace App\Http\Controllers;

use App\Models\RecurringTransaction;
use App\Enums\TransactionType;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Support\Facades\Redirect;

class RecurringTransactionController extends Controller
{
    public function index(Request $request): View
    {
        $recurrings = $request->user()->recurringTransactions()
            ->with(['account', 'category', 'creditCard'])
            ->orderBy('next_date')
            ->paginate(15);

        return view('recurring_transactions.index', compact('recurrings'));
    }

    public function create(Request $request): View
    {
        $accounts = $request->user()->accounts()->active()->orderBy('name')->get();
        $categories = $request->user()->categories()->active()->orderBy('name')->get();
        $creditCards = $request->user()->creditCards()->active()->orderBy('name')->get();
        
        return view('recurring_transactions.create', [
            'types' => TransactionType::cases(),
            'accounts' => $accounts,
            'categories' => $categories,
            'creditCards' => $creditCards,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'string'],
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'account_id' => ['nullable', 'exists:accounts,id'],
            'credit_card_id' => ['nullable', 'exists:credit_cards,id'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'frequency' => ['required', 'in:daily,weekly,monthly,yearly'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'is_active' => ['boolean'],
            'notes' => ['nullable', 'string'],
        ]);

        // Fast-forward next_date to the first future occurrence
        $nextDate = \Carbon\Carbon::parse($validated['start_date']);
        $today = \Carbon\Carbon::today();
        while ($nextDate->lt($today)) {
            $nextDate = match ($validated['frequency']) {
                'daily'   => $nextDate->addDay(),
                'weekly'  => $nextDate->addWeek(),
                'monthly' => $nextDate->addMonthNoOverflow(),
                'yearly'  => $nextDate->addYearNoOverflow(),
            };
        }
        $validated['next_date'] = $nextDate->toDateString();
        $validated['is_active'] = $request->boolean('is_active', true);

        $request->user()->recurringTransactions()->create($validated);

        return Redirect::route('recurring-transactions.index')->with('success', 'Despesa/Receita Recorrente criada com sucesso!');
    }

    public function show(string $id)
    {
        // Not used
    }

    public function edit(Request $request, string $id): View
    {
        $recurringTransaction = $request->user()->recurringTransactions()->findOrFail($id);

        $accounts = $request->user()->accounts()->active()->orderBy('name')->get();
        $categories = $request->user()->categories()->active()->orderBy('name')->get();
        $creditCards = $request->user()->creditCards()->active()->orderBy('name')->get();
        
        return view('recurring_transactions.edit', [
            'recurring' => $recurringTransaction,
            'types' => TransactionType::cases(),
            'accounts' => $accounts,
            'categories' => $categories,
            'creditCards' => $creditCards,
        ]);
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        $recurringTransaction = $request->user()->recurringTransactions()->findOrFail($id);

        $validated = $request->validate([
            'type' => ['required', 'string'],
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'account_id' => ['nullable', 'exists:accounts,id'],
            'credit_card_id' => ['nullable', 'exists:credit_cards,id'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'frequency' => ['required', 'in:daily,weekly,monthly,yearly'],
            'start_date' => ['required', 'date'],
            'next_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'is_active' => ['boolean'],
            'notes' => ['nullable', 'string'],
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);

        $recurringTransaction->update($validated);

        return Redirect::route('recurring-transactions.index')->with('success', 'Atualizado com sucesso!');
    }

    public function destroy(Request $request, string $id): RedirectResponse
    {
        $recurringTransaction = $request->user()->recurringTransactions()->findOrFail($id);
        
        $recurringTransaction->delete();

        return Redirect::route('recurring-transactions.index')->with('success', 'Excluído com sucesso!');
    }
}
