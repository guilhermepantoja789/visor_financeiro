<?php

namespace App\Models;

use App\Enums\TransactionType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'account_id',
        'credit_card_invoice_id',
        'category_id',
        'type',
        'description',
        'amount',
        'date',
        'is_recurring',
        'recurring_frequency',
        'installment_number',
        'installment_total',
        'installment_group_id',
        'transfer_group_id',
        'notes',
        'tags',
    ];

    protected function casts(): array
    {
        return [
            'type' => TransactionType::class,
            'amount' => 'decimal:2',
            'date' => 'date',
            'is_recurring' => 'boolean',
            'installment_number' => 'integer',
            'installment_total' => 'integer',
            'tags' => 'array',
        ];
    }

    // ── Relationships ──────────────────────────────────────────

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function creditCardInvoice(): BelongsTo
    {
        return $this->belongsTo(CreditCardInvoice::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    // ── Scopes ─────────────────────────────────────────────────

    public function scopeOfType($query, TransactionType $type)
    {
        return $query->where('type', $type);
    }

    public function scopeInPeriod($query, $start, $end)
    {
        return $query->whereBetween('date', [$start, $end]);
    }

    public function scopeCurrentMonth($query)
    {
        return $query->whereBetween('date', [
            now()->startOfMonth(),
            now()->endOfMonth(),
        ]);
    }

    public function scopeRecurring($query)
    {
        return $query->where('is_recurring', true);
    }

    public function scopeNotTransfer($query)
    {
        return $query->whereNull('transfer_group_id');
    }

    public function scopeIsTransfer($query)
    {
        return $query->whereNotNull('transfer_group_id');
    }

    // ── Helpers ────────────────────────────────────────────────

    public function isIncome(): bool
    {
        return $this->type === TransactionType::INCOME;
    }

    public function isExpense(): bool
    {
        return $this->type === TransactionType::EXPENSE;
    }

    public function isCreditCard(): bool
    {
        return $this->credit_card_invoice_id !== null;
    }

    public function isInstallment(): bool
    {
        return $this->installment_total !== null && $this->installment_total > 1;
    }

    public function isTransfer(): bool
    {
        return $this->transfer_group_id !== null;
    }

    public function installmentLabel(): ?string
    {
        if (! $this->isInstallment()) {
            return null;
        }

        return "{$this->installment_number}/{$this->installment_total}";
    }

    /**
     * Retorna todas as parcelas do mesmo grupo.
     */
    public function installmentSiblings()
    {
        if (! $this->installment_group_id) {
            return collect();
        }

        return static::where('installment_group_id', $this->installment_group_id)
            ->where('id', '!=', $this->id)
            ->orderBy('installment_number')
            ->get();
    }

    /**
     * Retorna a outra perna da transferência (se for uma transferência).
     */
    public function transferSibling()
    {
        if (! $this->transfer_group_id) {
            return null;
        }

        return static::where('transfer_group_id', $this->transfer_group_id)
            ->where('id', '!=', $this->id)
            ->first();
    }
}
