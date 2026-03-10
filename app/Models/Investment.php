<?php

namespace App\Models;

use App\Enums\InvestmentType;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Investment extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'type',
        'institution',
        'ticker',
        'quantity',
        'average_price',
        'current_price',
        'invested_amount',
        'current_amount',
        'annual_yield_rate',
        'yield_index',
        'yield_rate',
        'start_date',
        'last_yield_at',
        'maturity_date',
        'snapshot_day',
        'is_active',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'type' => InvestmentType::class,
            'quantity' => 'decimal:8',
            'average_price' => 'decimal:2',
            'current_price' => 'decimal:2',
            'invested_amount' => 'decimal:2',
            'current_amount' => 'decimal:2',
            'annual_yield_rate' => 'decimal:4',
            'yield_rate' => 'decimal:2',
            'start_date' => 'date',
            'last_yield_at' => 'datetime',
            'maturity_date' => 'date',
            'snapshot_day' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    // ── Relationships ──────────────────────────────────────────

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(InvestmentMovement::class);
    }

    public function snapshots(): HasMany
    {
        return $this->hasMany(InvestmentSnapshot::class);
    }

    public function latestSnapshot(): HasOne
    {
        return $this->hasOne(InvestmentSnapshot::class)->latestOfMany(
            ['year', 'month'],
        );
    }

    // ── Scopes ─────────────────────────────────────────────────

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOfType($query, InvestmentType $type)
    {
        return $query->where('type', $type);
    }

    // ── Helpers ────────────────────────────────────────────────

    public function isTesouroSelic(): bool
    {
        return $this->type === InvestmentType::TESOURO_SELIC;
    }

    /**
     * Rentabilidade percentual.
     */
    public function profitPercentage(): float
    {
        if ($this->invested_amount <= 0) {
            return 0;
        }

        return (($this->current_amount - $this->invested_amount) / $this->invested_amount) * 100;
    }

    /**
     * Lucro/prejuízo absoluto.
     */
    public function profitAmount(): float
    {
        return $this->current_amount - $this->invested_amount;
    }

    /**
     * Categoria do investimento (Renda Fixa, Renda Variável, etc.).
     */
    public function categoryLabel(): string
    {
        return $this->type->category();
    }

    // ── IOF / IR ───────────────────────────────────────────────

    /**
     * Days since investment started (for tax calculation).
     */
    public function daysSinceStart(): int
    {
        $start = $this->start_date ?? $this->created_at;
        return $start ? (int) Carbon::parse($start)->diffInDays(now()) : 0;
    }

    /**
     * IR rate based on holding period (tabela regressiva).
     * Only applies to taxable types (CDB, Tesouro, etc.).
     */
    public function irRate(): float
    {
        if (!$this->type->isTaxable()) {
            return 0;
        }

        $days = $this->daysSinceStart();

        return match (true) {
            $days <= 180 => 22.5,
            $days <= 360 => 20.0,
            $days <= 720 => 17.5,
            default => 15.0,
        };
    }

    /**
     * IOF rate based on holding period (first 30 days only).
     * Tabela regressiva IOF: 96% no dia 1, decresce até 0% no dia 30.
     */
    public function iofRate(): float
    {
        if (!$this->type->isTaxable()) {
            return 0;
        }

        $days = $this->daysSinceStart();

        if ($days <= 0 || $days > 30) {
            return 0;
        }

        // IOF table: day 1 = 96%, day 2 = 93%, ... day 29 = 3%, day 30 = 0%
        // Index 0 = day 1, index 1 = day 2, ..., index 29 = day 30
        $iofTable = [96,93,90,86,83,80,76,73,70,66,63,60,56,53,50,46,43,40,36,33,30,26,23,20,16,13,10,6,3,0];

        return $iofTable[$days - 1] ?? 0;
    }

    /**
     * Tax deductions breakdown.
     */
    public function taxDeductions(): array
    {
        if ($this->isTesouroSelic()) {
            return ['ir' => 0, 'iof' => 0, 'total' => 0];
        }

        $yield = $this->profitAmount();

        if ($yield <= 0) {
            return ['ir' => 0, 'iof' => 0, 'total' => 0];
        }

        $iof = $yield * ($this->iofRate() / 100);
        $yieldAfterIof = $yield - $iof;
        $ir = $yieldAfterIof * ($this->irRate() / 100);

        return [
            'ir' => round($ir, 2),
            'iof' => round($iof, 2),
            'total' => round($ir + $iof, 2),
        ];
    }

    /**
     * Net amount (after IR and IOF deductions on yield).
     * For Tesouro Selic with snapshots, uses latest snapshot net_amount.
     */
    public function netAmount(): float
    {
        return $this->netAmountAt(now());
    }

    /**
     * Net amount calculated for a specific historical date.
     */
    public function netAmountAt(Carbon $date): float
    {
        // Tesouro Selic: use snapshot net value at that specific date
        if ($this->isTesouroSelic()) {
            $snapshot = $this->snapshots()
                ->where(function ($q) use ($date) {
                    $q->where('year', '<', $date->year)
                      ->orWhere(function ($q2) use ($date) {
                          $q2->where('year', $date->year)
                             ->where('month', '<=', $date->month);
                      });
                })->orderByDesc('year')->orderByDesc('month')->first();

            return $snapshot ? (float) $snapshot->net_amount : 0;
        }

        // For regular investments, we need to reconstruct the state as of $date
        // We sum all movements up to $date
        $movements = $this->movements()->where('date', '<=', $date->toDateString())->get();
        if ($movements->isEmpty() && (!$this->start_date || Carbon::parse($this->start_date)->gt($date))) {
            return 0; // Investment didn't exist yet
        }

        $aportes = $movements->where('type', 'aporte')->sum('amount');
        $resgates = $movements->where('type', 'resgate')->sum('amount');
        $rendimentos = $movements->whereIn('type', ['rendimento', 'dividendo', 'jcp', 'amortizacao'])->sum('amount');

        $invested = $aportes - $resgates;
        $current = $invested + $rendimentos;
        
        // If it's today or later, we can just use the cached DB values if they exist
        // to save queries, but only if we haven't done any filtering. Since we did, we use the reconstructed ones.
        // But if it's strictly now(), it's usually faster to use $this->current_amount, so we fallback to that if the date is today
        if ($date->isSameDay(now()) && $this->current_amount > 0) {
            $current = (float) $this->current_amount;
            $invested = (float) $this->invested_amount;
        }

        if (!$this->type->isTaxable()) {
            return round((float) $current, 2);
        }

        $yield = $current - $invested;
        if ($yield <= 0) {
            return round((float) $current, 2);
        }

        $start = $this->start_date ?? $this->created_at;
        $days = $start ? (int) Carbon::parse($start)->diffInDays($date) : 0;
        if ($days < 0) return 0;

        // Historical IR Rate
        $irRate = match (true) {
            $days <= 180 => 22.5,
            $days <= 360 => 20.0,
            $days <= 720 => 17.5,
            default => 15.0,
        };

        // Historical IOF Rate
        $iofRate = 0;
        if ($days > 0 && $days <= 30) {
            $iofTable = [96,93,90,86,83,80,76,73,70,66,63,60,56,53,50,46,43,40,36,33,30,26,23,20,16,13,10,6,3,0];
            $iofRate = $iofTable[$days - 1] ?? 0;
        }

        $iof = $yield * ($iofRate / 100);
        $yieldAfterIof = $yield - $iof;
        $ir = $yieldAfterIof * ($irRate / 100);

        return round($current - ($iof + $ir), 2);
    }

    /**
     * Recalcula os totais a partir dos movimentos.
     */
    public function recalculateFromMovements(): void
    {
        $aportes = $this->movements()
            ->where('type', 'aporte')
            ->sum('amount');

        $resgates = $this->movements()
            ->where('type', 'resgate')
            ->sum('amount');

        $rendimentos = $this->movements()
            ->whereIn('type', ['rendimento', 'dividendo', 'jcp', 'amortizacao'])
            ->sum('amount');

        $this->update([
            'invested_amount' => $aportes - $resgates,
            'current_amount' => $aportes - $resgates + $rendimentos,
        ]);
    }

    /**
     * Sync current values from the latest snapshot (for Tesouro Selic).
     */
    public function syncFromLatestSnapshot(): void
    {
        $snapshot = $this->snapshots()->orderByDesc('year')->orderByDesc('month')->first();

        if ($snapshot) {
            $this->update([
                'invested_amount' => $snapshot->invested_amount,
                'current_amount' => $snapshot->net_amount,
            ]);
        }
    }
}
