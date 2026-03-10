<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Account;

class RecalculateAccountsBalance extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'accounts:recalculate-balance';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Recalculates the balance of all accounts based on their transactions';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Recalculating account balances...');

        $accounts = Account::all();

        if ($accounts->isEmpty()) {
            $this->info('No accounts found.');
            return;
        }

        $bar = $this->output->createProgressBar($accounts->count());
        $bar->start();

        foreach ($accounts as $account) {
            $account->recalculateBalance();
            $bar->advance();
        }

        $bar->finish();
        
        $this->newLine();
        $this->info('All account balances recalculated successfully!');
    }
}
