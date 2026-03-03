<?php

namespace App\Models;

use App\Enums\InvestmentType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
}
