<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $users = \App\Models\User::all();

        foreach ($users as $user) {
            $firstAccount = $user->accounts()->active()->first();

            if (!$firstAccount) {
                continue; // No account to backfill into
            }

            // 1. Backfill PAID Invoices
            $paidInvoices = \App\Models\CreditCardInvoice::whereHas('creditCard', function ($q) use ($user) {
                $q->where('user_id', $user->id);
            })->where('status', \App\Enums\InvoiceStatus::PAID)->get();

            $paymentCategory = $user->categories()->where('name', 'Pagamento de Fatura')->first();

            foreach ($paidInvoices as $invoice) {
                // Ignore if a transaction already exists for this invoice amount on this date roughly
                $exists = $user->transactions()
                    ->where('category_id', $paymentCategory?->id)
                    ->where('amount', $invoice->paid_amount)
                    ->exists();

                if (!$exists && $invoice->paid_amount > 0) {
                    $user->transactions()->create([
                        'account_id' => $firstAccount->id,
                        'category_id' => $paymentCategory?->id,
                        'type' => \App\Enums\TransactionType::EXPENSE,
                        'description' => 'Pagamento Fatura Cartão ' . $invoice->creditCard->name,
                        'amount' => $invoice->paid_amount,
                        'date' => $invoice->updated_at->toDateString(), // approximate payment date
                        'notes' => 'Backfill Fatura ' . $invoice->referenceLabel(),
                        'is_recurring' => false,
                    ]);
                }
            }

            // 2. Backfill Investment Movements
            $movements = \App\Models\InvestmentMovement::whereHas('investment', function ($q) use ($user) {
                $q->where('user_id', $user->id);
            })->get();

            $contributionCategory = $user->categories()->where('name', 'Aporte de Investimento')->first();
            $withdrawalCategory = $user->categories()->where('name', 'Resgate de Investimento')->first();

            foreach ($movements as $movement) {
                $isWithdrawal = $movement->type === \App\Enums\InvestmentMovementType::WITHDRAWAL;
                $catId = $isWithdrawal ? $withdrawalCategory?->id : $contributionCategory?->id;
                $txType = $isWithdrawal ? \App\Enums\TransactionType::INCOME : \App\Enums\TransactionType::EXPENSE;
                
                $exists = $user->transactions()
                    ->where('category_id', $catId)
                    ->where('amount', $movement->amount)
                    ->exists();

                if (!$exists) {
                    $descLabel = $isWithdrawal ? 'Resgate' : 'Aporte';
                    $user->transactions()->create([
                        'account_id' => $firstAccount->id,
                        'category_id' => $catId,
                        'type' => $txType,
                        'description' => $descLabel . ' - ' . $movement->investment->name,
                        'amount' => $movement->amount,
                        'date' => $movement->date->toDateString(),
                        'notes' => 'Backfill: ' . $movement->notes,
                        'is_recurring' => false,
                    ]);
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Safe down: don't delete to avoid breaking historical data randomly
    }
};
