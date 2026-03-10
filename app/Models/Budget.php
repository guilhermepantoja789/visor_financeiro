<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Budget extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'category_id',
        'name',
        'amount',
        'year',
        'month',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'year' => 'integer',
            'month' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    // ── Relationships ──────────────────────────────────────────

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    // ── Scopes ─────────────────────────────────────────────────

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeForMonth($query, int $year, int $month)
    {
        return $query->where('year', $year)->where('month', $month);
    }

    public function scopeCurrentMonth($query)
    {
        return $query->forMonth(now()->year, now()->month);
    }

    // ── Helpers ────────────────────────────────────────────────

    /**
     * Total gasto na categoria neste mês de orçamento.
     * Para transações em cartão de crédito, usa o mês da fatura (reference_date).
     * Para as demais, usa a data da transação.
     */
    public function spentAmount(): float
    {
        return $this->buildBudgetQuery()->sum('amount');
    }

    /**
     * Quanto resta do orçamento.
     */
    public function remainingAmount(): float
    {
        return $this->amount - $this->spentAmount();
    }

    /**
     * Quanto do gasto veio de parcelas (installments).
     */
    public function spentInstallmentsAmount(): float
    {
        return $this->buildBudgetQuery()
            ->whereNotNull('installment_group_id')
            ->sum('amount');
    }

    /**
     * Retorna as transações que compõem o gasto deste orçamento.
     */
    public function getTransactions()
    {
        $base = fn ($q) => $q->where('user_id', $this->user_id)
            ->where('type', 'expense')
            ->notTransfer()
            ->when($this->category_id, fn ($q, $id) => $q->where('category_id', $id));

        $regular = Transaction::where(function ($q) use ($base) {
            $base($q);
            $q->whereNull('credit_card_invoice_id')
              ->whereYear('date', $this->year)
              ->whereMonth('date', $this->month);
        });

        $card = Transaction::where(function ($q) use ($base) {
            $base($q);
            $q->whereNotNull('credit_card_invoice_id')
              ->whereHas('creditCardInvoice', fn ($iq) =>
                  $iq->whereYear('reference_date', $this->year)
                     ->whereMonth('reference_date', $this->month)
              );
        });

        return $regular->union($card)->orderByDesc('date')->get();
    }

    /**
     * Query base para calcular gastos do orçamento.
     * - Transações sem cartão: filtradas pela data da transação.
     * - Transações com cartão: filtradas pelo mês/ano da fatura (reference_date).
     */
    private function buildBudgetQuery()
    {
        $baseConstraints = function ($q) {
            $q->where('user_id', $this->user_id)
              ->where('type', 'expense')
              ->notTransfer();

            if ($this->category_id) {
                $q->where('category_id', $this->category_id);
            }
        };

        // Transações normais (sem cartão): usa a data da transação
        $regularQuery = Transaction::where(function ($q) use ($baseConstraints) {
            $baseConstraints($q);
            $q->whereNull('credit_card_invoice_id')
              ->whereYear('date', $this->year)
              ->whereMonth('date', $this->month);
        });

        // Transações no cartão: usa o mês da fatura (reference_date)
        $cardQuery = Transaction::where(function ($q) use ($baseConstraints) {
            $baseConstraints($q);
            $q->whereNotNull('credit_card_invoice_id')
              ->whereHas('creditCardInvoice', function ($invoiceQ) {
                  $invoiceQ->whereYear('reference_date', $this->year)
                           ->whereMonth('reference_date', $this->month);
              });
        });

        // Combina com UNION
        return Transaction::fromSub(
            $regularQuery->select('amount', 'installment_group_id')
                ->unionAll($cardQuery->select('amount', 'installment_group_id')),
            'budget_transactions'
        );
    }

    /**
     * Percentual utilizado do orçamento.
     */
    public function usagePercentage(): float
    {
        if ($this->amount <= 0) {
            return 0;
        }

        return ($this->spentAmount() / $this->amount) * 100;
    }

    public function periodLabel(): string
    {
        $months = [
            1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março',
            4 => 'Abril', 5 => 'Maio', 6 => 'Junho',
            7 => 'Julho', 8 => 'Agosto', 9 => 'Setembro',
            10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro',
        ];

        return ($months[$this->month] ?? '') . '/' . $this->year;
    }
}
