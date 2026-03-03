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
            $aporteCategory = $user->categories()->where('name', 'Aporte de Investimento')->first();

            // Find investments that have invested_amount > 0 but NO movements
            $investmentsWithoutMovements = \App\Models\Investment::where('user_id', $user->id)
                ->where('invested_amount', '>', 0)
                ->doesntHave('movements')
                ->get();

            foreach ($investmentsWithoutMovements as $investment) {
                $movementDate = $investment->start_date ?? $investment->created_at;

                // 1. Create the Movement
                $investment->movements()->create([
                    'type' => \App\Enums\InvestmentMovementType::APORTE->value,
                    'amount' => $investment->invested_amount,
                    'date' => $movementDate,
                    'notes' => 'Aporte inicial automático (Backfill)',
                ]);

                // 2. Create the Bank Transaction (if an account exists)
                if ($firstAccount) {
                    $exists = $user->transactions()
                        ->where('category_id', $aporteCategory?->id)
                        ->where('amount', $investment->invested_amount)
                        ->whereDate('date', $movementDate)
                        ->exists();

                    if (!$exists) {
                        $user->transactions()->create([
                            'account_id' => $firstAccount->id,
                            'category_id' => $aporteCategory?->id,
                            'type' => \App\Enums\TransactionType::EXPENSE,
                            'description' => 'Aporte Inicial - ' . $investment->name,
                            'amount' => $investment->invested_amount,
                            'date' => $movementDate->toDateString(),
                            'notes' => 'Backfill: Débito referente à criação do investimento antigo',
                            'is_recurring' => false,
                        ]);
                    }
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No safe way to reverse this without risking actual legitimate data
    }
};
