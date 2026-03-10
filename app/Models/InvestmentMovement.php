<?php

namespace App\Models;

use App\Enums\InvestmentMovementType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvestmentMovement extends Model
{
    use HasFactory;

    protected $fillable = [
        'investment_id',
        'type',
        'quantity',
        'unit_price',
        'amount',
        'date',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'type' => InvestmentMovementType::class,
            'quantity' => 'decimal:8',
            'unit_price' => 'decimal:2',
            'amount' => 'decimal:2',
            'date' => 'date',
        ];
    }

    // ── Relationships ──────────────────────────────────────────

    public function investment(): BelongsTo
    {
        return $this->belongsTo(Investment::class);
    }

    // ── Helpers ────────────────────────────────────────────────

    public function isCredit(): bool
    {
        return $this->type->isCredit();
    }

    /**
     * Calculates the net amount of a yield movement, discounting IR and IOF
     * based on the investment's holding period up to the movement's date.
     */
    public function netAmount(): float
    {
        if (!in_array($this->type->value, ['rendimento', 'dividendo', 'jcp', 'amortizacao'])) {
            return (float) $this->amount;
        }

        $investment = $this->investment;
        if (!$investment || !$investment->type->isTaxable() || $investment->isTesouroSelic()) {
            return (float) $this->amount;
        }

        $start = $investment->start_date ?? $investment->created_at;
        $days = $start ? (int) \Carbon\Carbon::parse($start)->diffInDays($this->date) : 0;
        
        if ($days < 0) $days = 0;

        // IR Rate
        $irRate = match (true) {
            $days <= 180 => 22.5,
            $days <= 360 => 20.0,
            $days <= 720 => 17.5,
            default => 15.0,
        };

        // IOF Rate
        $iofRate = 0;
        if ($days > 0 && $days <= 30) {
            $iofTable = [96,93,90,86,83,80,76,73,70,66,63,60,56,53,50,46,43,40,36,33,30,26,23,20,16,13,10,6,3,0];
            $iofRate = $iofTable[$days - 1] ?? 0;
        }

        $yield = (float) $this->amount;
        $iofAmount = $yield * ($iofRate / 100);
        $yieldAfterIof = $yield - $iofAmount;
        $irAmount = $yieldAfterIof * ($irRate / 100);

        return round($yield - ($iofAmount + $irAmount), 2);
    }
}
