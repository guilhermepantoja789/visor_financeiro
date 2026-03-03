<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CdiService
{
    private const BCB_BASE_URL = 'https://api.bcb.gov.br/dados/serie/bcdata.sgs.12/dados';

    /**
     * Get the latest daily CDI rate (as a decimal factor).
     * Cached for 6 hours.
     */
    public function getDailyRate(): float
    {
        return Cache::remember('cdi_daily_rate', 21600, function () {
            try {
                $response = Http::timeout(10)->get(self::BCB_BASE_URL . '/ultimos/1', [
                    'formato' => 'json',
                ]);

                if (!$response->ok() || empty($response->json())) {
                    return $this->fallbackRate();
                }

                $data = $response->json();
                $dailyRate = (float) str_replace(',', '.', $data[0]['valor']) / 100;

                Log::info("CDI daily rate fetched: {$dailyRate}");
                return $dailyRate;
            } catch (\Throwable $e) {
                Log::error('CDI fetch error: ' . $e->getMessage());
                return $this->fallbackRate();
            }
        });
    }

    /**
     * Get historical CDI rates for a date range.
     * Returns array of ['date' => Carbon, 'rate' => float (decimal)]
     * Cached for 24h per date range.
     */
    public function getHistoricalRates(Carbon $from, Carbon $to): array
    {
        $cacheKey = "cdi_historical_{$from->format('Ymd')}_{$to->format('Ymd')}";

        return Cache::remember($cacheKey, 86400, function () use ($from, $to) {
            try {
                $response = Http::timeout(15)->get(self::BCB_BASE_URL, [
                    'formato' => 'json',
                    'dataInicial' => $from->format('d/m/Y'),
                    'dataFinal' => $to->format('d/m/Y'),
                ]);

                if (!$response->ok() || empty($response->json())) {
                    Log::warning('BCB historical CDI API failed');
                    return [];
                }

                $data = $response->json();
                $rates = [];

                foreach ($data as $entry) {
                    $rates[] = [
                        'date' => Carbon::createFromFormat('d/m/Y', $entry['data']),
                        'rate' => (float) str_replace(',', '.', $entry['valor']) / 100,
                    ];
                }

                Log::info("CDI historical rates fetched: {$from->format('d/m/Y')} to {$to->format('d/m/Y')}, " . count($rates) . " days");

                return $rates;
            } catch (\Throwable $e) {
                Log::error('CDI historical fetch error: ' . $e->getMessage());
                return [];
            }
        });
    }

    /**
     * Calculate compound yield using historical day-by-day rates.
     * Falls back to single-rate calculation if historical data is unavailable.
     */
    public function calculateCompoundYield(
        float $amount,
        float $yieldRate,
        string $yieldIndex,
        Carbon $from,
        Carbon $to,
        ?float $annualYieldRate = null,
    ): float {
        if ($amount <= 0) return 0;

        // For PREFIXADO, use fixed rate — no need for historical CDI
        if (strtoupper($yieldIndex) === 'PREFIXADO') {
            $dailyFactor = $annualYieldRate
                ? pow(1 + ($annualYieldRate / 100), 1 / 252) - 1
                : 0;
            $businessDays = $this->countBusinessDays($from, $to);
            return round($amount * pow(1 + $dailyFactor, $businessDays), 2);
        }

        // For CDI/SELIC/IPCA: fetch historical rates
        $historicalRates = $this->getHistoricalRates($from, $to);

        if (empty($historicalRates)) {
            // Fallback: use today's rate for all days
            $dailyFactor = $this->getDailyRate() * ($yieldRate / 100);
            $businessDays = $this->countBusinessDays($from, $to);
            return round($amount * pow(1 + $dailyFactor, $businessDays), 2);
        }

        // Apply each day's actual CDI rate compounded
        $multiplier = $yieldRate / 100;
        $accumulated = $amount;

        foreach ($historicalRates as $entry) {
            $dayFactor = $entry['rate'] * $multiplier;
            $accumulated *= (1 + $dayFactor);
        }

        return round($accumulated, 2);
    }

    /**
     * Get the daily factor for a single day (for daily updates).
     */
    public function getDailyFactor(
        string $yieldIndex,
        float $yieldRate,
        ?float $annualYieldRate = null,
    ): float {
        return match (strtoupper($yieldIndex)) {
            'CDI', 'SELIC', 'IPCA' => $this->getDailyRate() * ($yieldRate / 100),
            'PREFIXADO' => $annualYieldRate
                ? pow(1 + ($annualYieldRate / 100), 1 / 252) - 1
                : 0,
            default => 0,
        };
    }

    private function fallbackRate(): float
    {
        $annualRate = 0.1325;
        return pow(1 + $annualRate, 1 / 252) - 1;
    }

    private function countBusinessDays(Carbon $from, Carbon $to): int
    {
        if ($from->gte($to)) return 0;
        $days = 0;
        $current = $from->copy()->addDay();
        while ($current->lte($to)) {
            if ($current->isWeekday()) $days++;
            $current->addDay();
        }
        return $days;
    }
}
