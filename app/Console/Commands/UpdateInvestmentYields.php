<?php

namespace App\Console\Commands;

use App\Models\Investment;
use App\Models\InvestmentMovement;
use App\Services\CdiService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class UpdateInvestmentYields extends Command
{
    protected $signature = 'investments:update-yields';
    protected $description = 'Calcula e aplica rendimentos nos investimentos de renda fixa, gerando movimentos mensais';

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

            // Break the period into monthly chunks to create per-month rendimento movements
            $runningAmount = $baseAmount;
            $investmentYield = 0;

            $current = $from->copy();

            while ($current->lt($to)) {
                // Determine the end of this chunk: either end of month or $to
                $chunkEnd = $current->copy()->endOfMonth()->startOfDay()->addDay(); // first day of next month
                if ($chunkEnd->gt($to)) {
                    $chunkEnd = $to->copy();
                }

                // Skip if same day
                if ($current->eq($chunkEnd)) {
                    break;
                }

                // Calculate yield for this specific period
                $newAmount = $cdiService->calculateCompoundYield(
                    $runningAmount,
                    (float) $investment->yield_rate,
                    $investment->yield_index,
                    $current,
                    $chunkEnd,
                    $investment->annual_yield_rate ? (float) $investment->annual_yield_rate : null,
                );

                $chunkYield = $newAmount - $runningAmount;

                if ($chunkYield > 0.005) {
                    // Use the last day of the month for the movement date
                    $movementDate = $chunkEnd->copy()->subDay();
                    if ($movementDate->lt($current)) {
                        $movementDate = $current->copy();
                    }

                    // Create/update rendimento movement for this month
                    InvestmentMovement::updateOrCreate(
                        [
                            'investment_id' => $investment->id,
                            'type' => 'rendimento',
                            'date' => $movementDate->toDateString(),
                        ],
                        [
                            'amount' => round($chunkYield, 2),
                            'notes' => "Rendimento ({$current->format('d/m/Y')} → {$chunkEnd->format('d/m/Y')})",
                        ],
                    );

                    $investmentYield += $chunkYield;
                    $this->line("  {$investment->name}: {$current->format('M/y')} +R$ " . number_format($chunkYield, 2, ',', '.'));
                }

                $runningAmount = $newAmount;
                $current = $chunkEnd->copy();
            }

            if ($investmentYield > 0) {
                $investment->update([
                    'current_amount' => round($runningAmount, 2),
                    'last_yield_at' => now(),
                ]);

                $totalYield += $investmentYield;

                $dayCount = $from->diffInDays($to);
                $this->line("  {$investment->name}: TOTAL R$ " . number_format($baseAmount, 2, ',', '.') .
                    " → R$ " . number_format($runningAmount, 2, ',', '.') .
                    " (+R$ " . number_format($investmentYield, 2, ',', '.') .
                    ") [{$dayCount} dias]");
            }
        }

        $this->info("Total de rendimentos aplicados: R$ " . number_format($totalYield, 2, ',', '.'));

        return self::SUCCESS;
    }
}
