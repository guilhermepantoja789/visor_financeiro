<?php

namespace App\Observers;

use App\Models\Transaction;
use App\Models\CreditCardInvoice;
use App\Models\Account;

class TransactionObserver
{
    /**
     * Handle the Transaction "saved" event (created or updated).
     */
    public function saved(Transaction $transaction): void
    {
        $this->recalculateInvoice($transaction);
        $this->recalculateAccount($transaction);

        // Se a transação mudou de fatura (ex: você editou e movemos no Controller pro mês certo)
        if ($transaction->isDirty('credit_card_invoice_id')) {
            $oldInvoiceId = $transaction->getOriginal('credit_card_invoice_id');
            if ($oldInvoiceId) {
                $oldInvoice = CreditCardInvoice::find($oldInvoiceId);
                $oldInvoice?->recalculateTotal();
            }
        }

        // Se a transação mudou de conta
        if ($transaction->isDirty('account_id')) {
            $oldAccountId = $transaction->getOriginal('account_id');
            if ($oldAccountId) {
                $oldAccount = Account::find($oldAccountId);
                $oldAccount?->recalculateBalance();
            }
        }
    }

    /**
     * Handle the Transaction "deleted" event.
     */
    public function deleted(Transaction $transaction): void
    {
        $this->recalculateInvoice($transaction);
        $this->recalculateAccount($transaction);
    }

    /**
     * Handle the Transaction "restored" event.
     */
    public function restored(Transaction $transaction): void
    {
        $this->recalculateInvoice($transaction);
        $this->recalculateAccount($transaction);
    }

    /**
     * Handle the Transaction "force deleted" event.
     */
    public function forceDeleted(Transaction $transaction): void
    {
        $this->recalculateInvoice($transaction);
        $this->recalculateAccount($transaction);
    }

    private function recalculateInvoice(Transaction $transaction): void
    {
        if ($transaction->credit_card_invoice_id) {
            $transaction->creditCardInvoice?->recalculateTotal();
        }
    }

    private function recalculateAccount(Transaction $transaction): void
    {
        if ($transaction->account_id) {
            $transaction->account?->recalculateBalance();
        }
    }
}
