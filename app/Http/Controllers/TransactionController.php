<?php

namespace App\Http\Controllers;

use App\Enums\TransactionType;
use App\Models\Category;
use App\Models\Transaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        // 1. Check if user is asking to clear filters
        if ($request->has('clear')) {
            $request->session()->forget('transaction_filters');
            return redirect()->route('transactions.index');
        }

        // 2. Load or update filters from session
        $filters = $request->session()->get('transaction_filters', []);
        
        // If there are ANY query parameters (except page), we update the session
        if (count($request->except('page')) > 0) {
            $filters = array_merge($filters, $request->except('page'));
            $request->session()->put('transaction_filters', $filters);
        }

        // Create a new request object based on the merged filters for easier handling
        $filterRequest = new Request($filters);

        $transactions = $request->user()
            ->transactions()
            ->with(['account', 'category', 'creditCardInvoice.creditCard'])
            ->when($filterRequest->type, fn ($q, $type) => $q->where('type', $type))
            ->when($filterRequest->category_id, fn ($q, $id) => $q->where('category_id', $id))
            ->when($filterRequest->account_id, fn ($q, $id) => $q->where('account_id', $id))
            ->when($filterRequest->date_from, fn ($q, $date) => $q->where('date', '>=', $date))
            ->when($filterRequest->date_to, fn ($q, $date) => $q->where('date', '<=', $date))
            ->when($filterRequest->tag, fn ($q, $tag) => $q->whereJsonContains('tags', $tag))
            ->when($filterRequest->search, fn ($q, $s) => $q->where('description', 'like', "%{$s}%"))
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate(25)
            // Append current filters to pagination links, so navigating pages doesn't lose them
            ->appends($filters);

        $accounts = $request->user()->accounts()->active()->orderBy('name')->get();
        $categories = $request->user()->categories()->active()->orderBy('name')->get();

        return view('transactions.index', [
            'transactions' => $transactions,
            'types' => TransactionType::cases(),
            'accounts' => $accounts,
            'categories' => $categories,
            'filters' => $filters, // Pass to view to repopulate forms
        ]);
    }

    public function create(Request $request): View
    {
        $accounts = $request->user()->accounts()->active()->orderBy('name')->get();
        $categories = $request->user()->categories()->active()->orderBy('name')->get();
        $creditCards = $request->user()->creditCards()->active()->orderBy('name')->get();

        return view('transactions.create', [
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
            'date' => ['required', 'date'],
            'account_id' => [
                'nullable',
                'exists:accounts,id',
                function ($attribute, $value, $fail) use ($request) {
                    if ($request->input('type') === TransactionType::TRANSFER->value && !$value) {
                        $fail('A conta de origem é obrigatória para transferências.');
                    }
                },
            ],
            'destination_account_id' => [
                'nullable',
                'exists:accounts,id',
                'different:account_id',
                function ($attribute, $value, $fail) use ($request) {
                    if ($request->input('type') === TransactionType::TRANSFER->value && !$value) {
                        $fail('A conta de destino é obrigatória para transferências.');
                    }
                },
            ],
            'credit_card_id' => ['nullable', 'exists:credit_cards,id'],
            'category_id' => [
                'nullable',
                'exists:categories,id',
                function ($attribute, $value, $fail) use ($request) {
                    if ($value) {
                        $category = Category::find($value);
                        if ($category && $category->type->value !== $request->input('type')) {
                            $fail('A categoria selecionada não pertence ao tipo da transação (' . ($request->input('type') === 'income' ? 'Receita' : 'Despesa') . ').');
                        }
                    }
                },
            ],
            'is_recurring' => ['boolean'],
            'installment_total' => ['nullable', 'integer', 'min:2', 'max:48'],
            'notes' => ['nullable', 'string'],
            'tags' => ['nullable', 'string'],
        ]);

        $validated['is_recurring'] = $request->boolean('is_recurring');
        $validated['tags'] = $validated['tags']
            ? array_map('trim', explode(',', $validated['tags']))
            : null;

        if ($validated['type'] === TransactionType::TRANSFER->value) {
            $groupId = Str::uuid()->toString();

            // Despesa (Origem)
            $expenseLeg = $validated;
            $expenseLeg['type'] = TransactionType::EXPENSE->value;
            $expenseLeg['transfer_group_id'] = $groupId;
            unset($expenseLeg['destination_account_id'], $expenseLeg['credit_card_id'], $expenseLeg['installment_total']);
            $request->user()->transactions()->create($expenseLeg);

            // Receita (Destino)
            $incomeLeg = $validated;
            $incomeLeg['type'] = TransactionType::INCOME->value;
            $incomeLeg['account_id'] = $validated['destination_account_id'];
            $incomeLeg['transfer_group_id'] = $groupId;
            unset($incomeLeg['destination_account_id'], $incomeLeg['credit_card_id'], $incomeLeg['installment_total']);
            $request->user()->transactions()->create($incomeLeg);

            return Redirect::route('transactions.index')->with('success', 'Transferência registrada com sucesso!');
        }

        // Handle credit card → create/find invoice
        if ($request->filled('credit_card_id')) {
            $creditCard = $request->user()->creditCards()->findOrFail($validated['credit_card_id']);
            $invoice = $this->resolveInvoice($creditCard, $validated['date']);
            $validated['credit_card_invoice_id'] = $invoice->id;
            $validated['account_id'] = null;
        }

        unset($validated['credit_card_id']);

        // Handle installments
        if (!empty($validated['installment_total']) && $validated['installment_total'] > 1) {
            $this->createInstallments($request->user(), $validated);
        } else {
            $request->user()->transactions()->create($validated);
        }

        return Redirect::route('transactions.index')->with('success', 'Transação registrada com sucesso!');
    }

    public function edit(Request $request, Transaction $transaction): View
    {
        $this->authorize('update', $transaction);

        $accounts = $request->user()->accounts()->active()->orderBy('name')->get();
        $categories = $request->user()->categories()->active()->orderBy('name')->get();
        $creditCards = $request->user()->creditCards()->active()->orderBy('name')->get();

        $transaction->load('creditCardInvoice.creditCard');

        return view('transactions.edit', [
            'transaction' => $transaction,
            'types' => TransactionType::cases(),
            'accounts' => $accounts,
            'categories' => $categories,
            'creditCards' => $creditCards,
        ]);
    }

    public function update(Request $request, Transaction $transaction): RedirectResponse
    {
        $this->authorize('update', $transaction);

        $validated = $request->validate([
            'type' => [
                'required',
                'string',
                function ($attribute, $value, $fail) use ($transaction) {
                    if ($transaction->isTransfer() && $value !== TransactionType::TRANSFER->value) {
                        $fail('Não é possível alterar o tipo de uma transferência. Exclua e recrie.');
                    }
                    if (!$transaction->isTransfer() && $value === TransactionType::TRANSFER->value) {
                        $fail('Não é possível transformar em transferência. Crie uma nova.');
                    }
                }
            ],
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'date' => ['required', 'date'],
            'account_id' => [
                'nullable',
                'exists:accounts,id',
                function ($attribute, $value, $fail) use ($request) {
                    if ($request->input('type') === TransactionType::TRANSFER->value && !$value) {
                        $fail('A conta de origem é obrigatória para transferências.');
                    }
                },
            ],
            'destination_account_id' => [
                'nullable',
                'exists:accounts,id',
                'different:account_id',
                function ($attribute, $value, $fail) use ($request) {
                    if ($request->input('type') === TransactionType::TRANSFER->value && !$value) {
                        $fail('A conta de destino é obrigatória para transferências.');
                    }
                },
            ],
            'credit_card_id' => ['nullable', 'exists:credit_cards,id'],
            'category_id' => [
                'nullable',
                'exists:categories,id',
                function ($attribute, $value, $fail) use ($request) {
                    if ($value) {
                        $category = Category::find($value);
                        if ($category && $category->type->value !== $request->input('type')) {
                            $fail('A categoria selecionada não pertence ao tipo da transação (' . ($request->input('type') === 'income' ? 'Receita' : 'Despesa') . ').');
                        }
                    }
                },
            ],
            'is_recurring' => ['boolean'],
            'recurring_frequency' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
            'tags' => ['nullable', 'string'],
        ]);

        $validated['is_recurring'] = $request->boolean('is_recurring');
        $validated['tags'] = $validated['tags']
            ? array_map('trim', explode(',', $validated['tags']))
            : null;

        if ($transaction->isTransfer()) {
            $isExpenseLeg = $transaction->type === TransactionType::EXPENSE;
            $expenseLeg = $isExpenseLeg ? $transaction : $transaction->transferSibling();
            $incomeLeg = $isExpenseLeg ? $transaction->transferSibling() : $transaction;

            if ($expenseLeg) {
                $expenseLeg->update([
                    'description' => $validated['description'],
                    'amount' => $validated['amount'],
                    'date' => $validated['date'],
                    'account_id' => $validated['account_id'],
                    'notes' => $validated['notes'],
                    'tags' => $validated['tags'],
                ]);
            }

            if ($incomeLeg) {
                $incomeLeg->update([
                    'description' => $validated['description'],
                    'amount' => $validated['amount'],
                    'date' => $validated['date'],
                    'account_id' => $validated['destination_account_id'],
                    'notes' => $validated['notes'],
                    'tags' => $validated['tags'],
                ]);
            }

            return Redirect::route('transactions.index')->with('success', 'Transferência atualizada com sucesso!');
        }

        if ($request->filled('credit_card_id')) {
            // User explicitly requested to move to a credit card
            $creditCard = $request->user()->creditCards()->findOrFail($validated['credit_card_id']);
            $invoice = $this->resolveInvoice($creditCard, $validated['date']);
            $validated['credit_card_invoice_id'] = $invoice->id;
            $validated['account_id'] = null;
        } elseif ($transaction->credit_card_invoice_id) {
            // Transaction is ALREADY on a credit card, but date might have changed
            // We must re-resolve the invoice for the new date
            $creditCard = $transaction->creditCardInvoice->creditCard;
            $invoice = $this->resolveInvoice($creditCard, $validated['date']);
            $validated['credit_card_invoice_id'] = $invoice->id;
        } else {
            // Explicitly not a credit card transaction
            $validated['credit_card_invoice_id'] = null;
        }

        unset($validated['credit_card_id']);

        $transaction->update($validated);

        return Redirect::route('transactions.index')->with('success', 'Transação atualizada com sucesso!');
    }

    public function destroy(Request $request, Transaction $transaction): RedirectResponse
    {
        $this->authorize('delete', $transaction);

        if ($transaction->isTransfer()) {
            $request->user()->transactions()
                ->where('transfer_group_id', $transaction->transfer_group_id)
                ->delete();

            return Redirect::route('transactions.index')->with('success', 'Transferência excluída com sucesso!');
        }

        // If group delete requested and transaction is an installment
        if ($request->boolean('delete_group') && $transaction->installment_group_id) {
            $deleted = $request->user()->transactions()
                ->where('installment_group_id', $transaction->installment_group_id)
                ->delete();

            return Redirect::route('transactions.index')
                ->with('success', "{$deleted} parcela(s) excluída(s)!");
        }

        $transaction->delete();

        return Redirect::route('transactions.index')->with('success', 'Transação excluída com sucesso!');
    }

    // ── Bulk Actions ──────────────────────────────────────────

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'transaction_ids' => ['required', 'array'],
            'transaction_ids.*' => ['exists:transactions,id'],
        ]);

        $deleted = $request->user()->transactions()
            ->whereIn('id', $validated['transaction_ids'])
            ->delete();

        return redirect()->route('transactions.index')->with('success', "{$deleted} transações excluídas com sucesso!");
    }

    public function bulkCategorize(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'transaction_ids' => ['required', 'array'],
            'transaction_ids.*' => ['exists:transactions,id'],
            'category_id' => ['required', 'exists:categories,id'],
        ]);

        $updated = $request->user()->transactions()
            ->whereIn('id', $validated['transaction_ids'])
            ->update(['category_id' => $validated['category_id']]);

        return redirect()->route('transactions.index')->with('success', "Categoria atualizada em {$updated} transações!");
    }

    // ── Installment Group Actions ─────────────────────────────

    /**
     * Show all installments in a group.
     */
    public function showGroup(Request $request, string $groupId): View
    {
        $transactions = $request->user()->transactions()
            ->where('installment_group_id', $groupId)
            ->with(['account', 'category', 'creditCardInvoice.creditCard'])
            ->orderBy('installment_number')
            ->get();

        abort_if($transactions->isEmpty(), 404);

        $totalAmount = $transactions->sum('amount');
        $first = $transactions->first();

        return view('transactions.installment-group', compact('transactions', 'totalAmount', 'first', 'groupId'));
    }

    /**
     * Batch edit shared fields across all installments in a group.
     */
    public function updateGroup(Request $request, string $groupId): RedirectResponse
    {
        $validated = $request->validate([
            'description' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'notes' => ['nullable', 'string'],
            'tags' => ['nullable', 'string'],
        ]);

        $validated['tags'] = $validated['tags']
            ? array_map('trim', explode(',', $validated['tags']))
            : null;

        $updated = 0;
        $transactions = $request->user()->transactions()
            ->where('installment_group_id', $groupId)
            ->get();

        foreach ($transactions as $transaction) {
            $transaction->update([
                'description' => $validated['description'],
                'category_id' => $validated['category_id'],
                'notes' => $validated['notes'],
                'tags' => $validated['tags'],
            ]);
            $updated++;
        }

        return redirect()->route('transactions.installments.show', $groupId)
            ->with('success', "{$updated} parcela(s) atualizada(s)!");
    }

    /**
     * Delete all installments in a group.
     */
    public function destroyGroup(Request $request, string $groupId): RedirectResponse
    {
        $deleted = $request->user()->transactions()
            ->where('installment_group_id', $groupId)
            ->delete();

        return Redirect::route('transactions.index')
            ->with('success', "{$deleted} parcela(s) excluída(s)!");
    }

    // ── Helpers ────────────────────────────────────────────────

    /**
     * Resolve (or create) the invoice for a credit card + transaction date.
     */
    private function resolveInvoice($creditCard, string $date)
    {
        $transactionDate = \Carbon\Carbon::parse($date);
        
        // Find out the closing date for the CURRENT month of the transaction
        $closingDayThisMonth = min($creditCard->closing_day, $transactionDate->daysInMonth);
        $closingDateThisMonth = $transactionDate->copy()->day($closingDayThisMonth)->endOfDay();

        // If transaction is strictly AFTER the closing time this month, it falls into the NEXT month's invoice
        if ($transactionDate->gt($closingDateThisMonth)) {
            $referenceDate = $transactionDate->copy()->startOfMonth()->addMonth();
        } else {
            $referenceDate = $transactionDate->copy()->startOfMonth();
        }

        $referenceDateStr = $referenceDate->toDateString();
        $invoice = $creditCard->invoices()->whereDate('reference_date', $referenceDateStr)->first();

        if (!$invoice) {
            $safeClosingDay = min($creditCard->closing_day, $referenceDate->daysInMonth);
            $safeDueDay = min($creditCard->due_day, $referenceDate->daysInMonth);

            // Due date might roll over to the NEXT month if due_day < closing_day 
            // e.g. closes on 20th, due on 5th (of next month)
            $dueDate = $referenceDate->copy()->day($safeDueDay);
            if ($creditCard->due_day <= $creditCard->closing_day) {
                $dueDate->addMonth();
            }

            $invoice = $creditCard->invoices()->create([
                'reference_date' => $referenceDateStr,
                'closing_date' => $referenceDate->copy()->day($safeClosingDay)->toDateString(),
                'due_date' => $dueDate->toDateString(),
                'total_amount' => 0,
                'paid_amount' => 0,
                'status' => 'open',
            ]);
        }

        return $invoice;
    }

    /**
     * Create multiple installments for a single purchase.
     */
    private function createInstallments($user, array $data): void
    {
        $total = $data['installment_total'];
        $installmentAmount = round($data['amount'] / $total, 2);
        $groupId = Str::uuid()->toString();
        $baseDate = \Carbon\Carbon::parse($data['date']);

        $creditCard = null;
        if (!empty($data['credit_card_invoice_id'])) {
            $initialInvoice = \App\Models\CreditCardInvoice::find($data['credit_card_invoice_id']);
            if ($initialInvoice) {
                $creditCard = $initialInvoice->creditCard;
            }
        }

        for ($i = 1; $i <= $total; $i++) {
            $installmentData = $data;
            $installmentData['amount'] = $installmentAmount;
            $installmentData['installment_number'] = $i;
            $installmentData['installment_total'] = $total;
            $installmentData['installment_group_id'] = $groupId;
            
            // Calc exact date for this installment
            $installmentDate = $baseDate->copy()->addMonthsNoOverflow($i - 1);
            $installmentData['date'] = $installmentDate->toDateString();

            // Resolve invoice for each installment date if credit card
            if ($creditCard) {
                $invoice = $this->resolveInvoice($creditCard, $installmentDate->toDateString());
                $installmentData['credit_card_invoice_id'] = $invoice->id;
            }

            unset($installmentData['installment_total_input']);
            $user->transactions()->create($installmentData);
        }
    }
}
