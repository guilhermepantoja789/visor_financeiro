<?php

namespace App\Http\Controllers;

use App\Enums\CreditCardFlag;
use App\Models\CreditCard;
use App\Models\CreditCardInvoice;
use App\Enums\InvoiceStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class CreditCardController extends Controller
{
    public function index(Request $request): View
    {
        $creditCards = $request->user()
            ->creditCards()
            ->withCount('invoices')
            ->when($request->has('status'), function ($query) use ($request) {
                if ($request->status === 'active') {
                    $query->where('is_active', true);
                } elseif ($request->status === 'inactive') {
                    $query->where('is_active', false);
                }
            })
            ->orderBy('name')
            ->get();

        return view('credit-cards.index', [
            'creditCards' => $creditCards,
        ]);
    }

    public function create(): View
    {
        return view('credit-cards.create', [
            'flags' => CreditCardFlag::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'flag' => ['required', 'string'],
            'last_four_digits' => ['nullable', 'string', 'size:4'],
            'credit_limit' => ['required', 'numeric', 'min:0'],
            'closing_day' => ['required', 'integer', 'min:1', 'max:31'],
            'due_day' => ['required', 'integer', 'min:1', 'max:31'],
            'color' => ['nullable', 'string', 'max:7'],
            'is_active' => ['boolean'],
            'notes' => ['nullable', 'string'],
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);

        $request->user()->creditCards()->create($validated);

        return Redirect::route('credit-cards.index')->with('success', 'Cartão criado com sucesso!');
    }

    public function show(Request $request, CreditCard $creditCard): View
    {
        // Load invoices, paginated or all, usually ordered by date descending
        $invoices = $creditCard->invoices()
            ->orderByDesc('reference_date')
            ->get();

        // Let's also load transactions for a specific invoice if selected
        $selectedInvoice = null;
        $transactions = null;

        if ($request->has('invoice_id')) {
            $selectedInvoice = $creditCard->invoices()->findOrFail($request->invoice_id);
            $transactions = $selectedInvoice->transactions()
                ->with(['category'])
                ->orderByDesc('date')
                ->get();
        }

        $accounts = $request->user()->accounts()->active()->orderBy('name')->get();

        return view('credit-cards.show', [
            'creditCard' => $creditCard,
            'invoices' => $invoices,
            'selectedInvoice' => $selectedInvoice,
            'transactions' => $transactions,
            'accounts' => $accounts,
        ]);
    }

    public function edit(CreditCard $creditCard): View
    {
        $this->authorize('update', $creditCard);

        return view('credit-cards.edit', [
            'creditCard' => $creditCard,
            'flags' => CreditCardFlag::cases(),
        ]);
    }

    public function update(Request $request, CreditCard $creditCard): RedirectResponse
    {
        $this->authorize('update', $creditCard);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'flag' => ['required', 'string'],
            'last_four_digits' => ['nullable', 'string', 'size:4'],
            'credit_limit' => ['required', 'numeric', 'min:0'],
            'closing_day' => ['required', 'integer', 'min:1', 'max:31'],
            'due_day' => ['required', 'integer', 'min:1', 'max:31'],
            'color' => ['nullable', 'string', 'max:7'],
            'is_active' => ['boolean'],
            'notes' => ['nullable', 'string'],
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);

        $creditCard->update($validated);

        return Redirect::route('credit-cards.index')->with('success', 'Cartão atualizado com sucesso!');
    }

    public function destroy(CreditCard $creditCard): RedirectResponse
    {
        $this->authorize('delete', $creditCard);

        $creditCard->delete();

        return Redirect::route('credit-cards.index')->with('success', 'Cartão excluído com sucesso!');
    }

    public function payInvoice(Request $request, CreditCardInvoice $invoice): RedirectResponse
    {
        // Must belong to the user
        abort_if($invoice->creditCard->user_id !== $request->user()->id, 403);

        $validated = $request->validate([
            'paid_amount' => ['required', 'numeric', 'min:0'],
            'account_id' => ['required', 'exists:accounts,id'],
        ]);

        $invoice->update([
            'status' => InvoiceStatus::PAID,
            'paid_amount' => $validated['paid_amount']
        ]);

        $category = $request->user()->categories()
            ->where('name', 'Pagamento de Fatura')
            ->first();

        // Register the payment flow out of the main account
        $request->user()->transactions()->create([
            'account_id' => $validated['account_id'],
            'category_id' => $category?->id,
            'type' => \App\Enums\TransactionType::EXPENSE,
            'description' => 'Pagamento Fatura Cartão ' . $invoice->creditCard->name,
            'amount' => $validated['paid_amount'],
            'date' => now()->toDateString(),
            'notes' => 'Fatura ' . $invoice->referenceLabel(),
            'is_recurring' => false,
        ]);

        return redirect()->back()->with('success', 'Fatura marcada como paga e debitada de sua conta!');
    }

    public function updateInvoiceDates(Request $request, CreditCardInvoice $invoice): RedirectResponse
    {
        abort_if($invoice->creditCard->user_id !== $request->user()->id, 403);

        $validated = $request->validate([
            'closing_date' => ['required', 'date'],
            'due_date'     => ['required', 'date'],
        ]);

        $invoice->update($validated);

        return redirect()->back()->with('success', 'Datas da fatura atualizadas com sucesso!');
    }
}
