<?php

namespace App\Console\Commands;

use App\Models\Investment;
use App\Services\CdiService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class UpdateInvestmentYields extends Command
{
    protected $signature = 'investments:update-yields';
    protected $description = 'Calcula e aplica rendimentos diários nos investimentos de renda fixa';

    public function handle(CdiService $cdiService): int
    {
        $investments = Investment::query()
            ->active()
            ->whereNotNull('yield_index')
            ->whereNotNull('yield_rate')
            ->where('current_amount', '>', 0)
            ->get();

        if ($investments->isEmpty()) {
            $this->info('Nenhum investimento com rendimento automático configurado.');
            return self::SUCCESS;
        }

        $this->info("Atualizando {$investments->count()} investimento(s)...");

        $totalYield = 0;

        foreach ($investments as $investment) {
            // Determine reference date
            $from = $investment->last_yield_at
                ? Carbon::parse($investment->last_yield_at)->startOfDay()
                : ($investment->start_date
                    ? Carbon::parse($investment->start_date)->startOfDay()
                    : Carbon::parse($investment->created_at)->startOfDay());

            $to = now()->startOfDay();

            if ($from->gte($to)) {
                $this->line("  {$investment->name}: já atualizado hoje");
                continue;
            }

            $baseAmount = $investment->last_yield_at
                ? (float) $investment->current_amount
                : (float) $investment->invested_amount;

            // Use historical rates for precise calculation
            $newAmount = $cdiService->calculateCompoundYield(
                $baseAmount,
                (float) $investment->yield_rate,
                $investment->yield_index,
                $from,
                $to,
                $investment->annual_yield_rate ? (float) $investment->annual_yield_rate : null,
            );

            $yield = $newAmount - $baseAmount;

            if ($yield > 0) {
                $investment->update([
                    'current_amount' => $newAmount,
                    'last_yield_at' => now(),
                ]);

                $totalYield += $yield;

                $dayCount = $from->diffInDays($to);
                $this->line("  {$investment->name}: R$ " . number_format($baseAmount, 2, ',', '.') .
                    " → R$ " . number_format($newAmount, 2, ',', '.') .
                    " (+R$ " . number_format($yield, 2, ',', '.') .
                    ") [{$dayCount} dias, taxas históricas]");
            }
        }

        $this->info("Total de rendimentos aplicados: R$ " . number_format($totalYield, 2, ',', '.'));

        return self::SUCCESS;
    }
}
