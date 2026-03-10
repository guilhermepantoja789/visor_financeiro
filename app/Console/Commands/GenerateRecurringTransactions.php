<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class GenerateRecurringTransactions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:generate-recurring-transactions';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate transactions from active recurring configurations.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $today = now()->startOfDay();

        $recurrings = \App\Models\RecurringTransaction::active()
            ->where('next_date', '<=', $today->format('Y-m-d'))
            ->get();

        $count = 0;

        foreach ($recurrings as $recurring) {
            // Check if end_date has passed
            if ($recurring->end_date && $today->gt(\Carbon\Carbon::parse($recurring->end_date))) {
                $recurring->update(['is_active' => false]);
                continue;
            }

            // Create the transaction for this period
            $recurring->user->transactions()->create([
                'account_id' => $recurring->account_id,
                'category_id' => $recurring->category_id,
                'credit_card_id' => $recurring->credit_card_id, // We'll need to handle invoices if it's on a card
                'type' => $recurring->type->value,
                'description' => $recurring->description,
                'amount' => $recurring->amount,
                'date' => $recurring->next_date,
                'is_recurring' => true,
                'notes' => $recurring->notes,
                'tags' => $recurring->tags,
            ]);

            // Calculate next date
            $nextDate = \Carbon\Carbon::parse($recurring->next_date);
            switch ($recurring->frequency) {
                case 'daily': $nextDate->addDay(); break;
                case 'weekly': $nextDate->addWeek(); break;
                case 'monthly': $nextDate->addMonthsNoOverflow(1); break;
                case 'yearly': $nextDate->addYearsNoOverflow(1); break;
            }

            $recurring->update(['next_date' => $nextDate->format('Y-m-d')]);
            $count++;
        }

        $this->info("Generated {$count} recurring transactions.");
    }
}
