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
            $user->categories()->firstOrCreate(
                ['name' => 'Pagamento de Fatura', 'type' => \App\Enums\TransactionType::EXPENSE],
                ['color' => '#6366f1', 'is_active' => true]
            );

            $user->categories()->firstOrCreate(
                ['name' => 'Aporte de Investimento', 'type' => \App\Enums\TransactionType::EXPENSE],
                ['color' => '#f59e0b', 'is_active' => true]
            );

            $user->categories()->firstOrCreate(
                ['name' => 'Resgate de Investimento', 'type' => \App\Enums\TransactionType::INCOME],
                ['color' => '#22c55e', 'is_active' => true]
            );
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // We won't remove them on rollback as they might be intrinsically linked to user transactions now.
    }
};
