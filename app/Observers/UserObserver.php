<?php

namespace App\Observers;

use App\Models\User;

class UserObserver
{
    /**
     * Handle the User "created" event.
     */
    public function created(User $user): void
    {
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

    /**
     * Handle the User "updated" event.
     */
    public function updated(User $user): void
    {
        //
    }

    /**
     * Handle the User "deleted" event.
     */
    public function deleted(User $user): void
    {
        //
    }

    /**
     * Handle the User "restored" event.
     */
    public function restored(User $user): void
    {
        //
    }

    /**
     * Handle the User "force deleted" event.
     */
    public function forceDeleted(User $user): void
    {
        //
    }
}
