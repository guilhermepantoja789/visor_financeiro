<?php

namespace App\Console\Commands;

use App\Models\Investment;
use App\Models\InvestmentMovement;
use Illuminate\Console\Command;

class ResetInvestmentYields extends Command
{
    protected $signature = 'investments:reset-yields {--confirm : Confirma a execução}';
    protected $description = 'Reseta todos os rendimentos calculados e recalcula com movimentos mensais';

    public function handle(): int
    {
        if (!$this->option('confirm')) {
            $this->warn('Este comando vai:');
            $this->line('  1. Resetar current_amount para invested_amount em TODOS os investimentos com yield automático');
            $this->line('  2. Limpar last_yield_at');
            $this->line('  3. Deletar TODAS as movimentações de rendimento');
            $this->line('  4. Recalcular tudo com movimentos mensais');
            $this->newLine();
            $this->info('Rode com --confirm para executar.');
            return self::SUCCESS;
        }

        // Find all investments with automatic yield
        $investments = Investment::query()
            ->active()
            ->whereNotNull('yield_index')
            ->whereNotNull('yield_rate')
            ->get();

        if ($investments->isEmpty()) {
            $this->info('Nenhum investimento com rendimento automático.');
            return self::SUCCESS;
        }

        $this->info("Encontrados {$investments->count()} investimento(s) com yield automático:");

        foreach ($investments as $inv) {
            $this->line("  [{$inv->id}] {$inv->name} ({$inv->type->value})");
            $this->line("    invested: R$ " . number_format($inv->invested_amount, 2, ',', '.'));
            $this->line("    current:  R$ " . number_format($inv->current_amount, 2, ',', '.'));
            $this->line("    last_yield_at: {$inv->last_yield_at}");

            // Delete rendimento movements
            $deleted = InvestmentMovement::where('investment_id', $inv->id)
                ->where('type', 'rendimento')
                ->delete();
            $this->line("    → Deletados {$deleted} movimentos de rendimento");

            // Reset to invested amount
            $inv->update([
                'current_amount' => $inv->invested_amount,
                'last_yield_at' => null,
            ]);
            $this->line("    → Reset: current_amount = R$ " . number_format($inv->invested_amount, 2, ',', '.'));
        }

        $this->newLine();
        $this->info('Reset completo! Agora recalculando com movimentos mensais...');
        $this->newLine();

        // Call the yield update command
        $this->call('investments:update-yields');

        return self::SUCCESS;
    }
}
