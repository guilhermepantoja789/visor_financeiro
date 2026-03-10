<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvestmentSnapshot extends Model
{
    use HasFactory;

    protected $fillable = [
        'investment_id',
        'year',
        'month',
        'invested_amount',
        'gross_amount',
        'net_amount',
        'quantity',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'month' => 'integer',
            'invested_amount' => 'decimal:2',
            'gross_amount' => 'decimal:2',
            'net_amount' => 'decimal:2',
            'quantity' => 'decimal:8',
        ];
    }

    public function investment(): BelongsTo
    {
        return $this->belongsTo(Investment::class);
    }

    /**
     * Period label like "Jan/26".
     */
    public function periodLabel(): string
    {
        $months = ['Jan','Fev','Mar','Abr','Mai','Jun','Jul','Ago','Set','Out','Nov','Dez'];
        return $months[$this->month - 1] . '/' . substr($this->year, 2);
    }

    /**
     * Profit from this snapshot.
     */
    public function profit(): float
    {
        return (float) $this->net_amount - (float) $this->invested_amount;
    }

    public function profitPercentage(): float
    {
        if ($this->invested_amount <= 0) return 0;
        return (($this->net_amount - $this->invested_amount) / $this->invested_amount) * 100;
    }
}
