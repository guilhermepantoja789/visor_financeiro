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
}
