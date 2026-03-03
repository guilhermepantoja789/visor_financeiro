<?php

namespace App\Models;

use App\Enums\CreditCardFlag;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class CreditCard extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'flag',
        'last_four_digits',
        'credit_limit',
        'closing_day',
        'due_day',
        'color',
        'is_active',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'flag' => CreditCardFlag::class,
            'credit_limit' => 'decimal:2',
            'closing_day' => 'integer',
            'due_day' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    // ── Relationships ──────────────────────────────────────────

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(CreditCardInvoice::class);
    }

    public function transactions(): HasManyThrough
    {
        return $this->hasManyThrough(Transaction::class, CreditCardInvoice::class);
    }

    // ── Scopes ─────────────────────────────────────────────────

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    // ── Helpers ────────────────────────────────────────────────

    public function currentInvoice(): ?CreditCardInvoice
    {
        return $this->invoices()
            ->where('reference_date', now()->startOfMonth()->toDateString())
            ->first();
    }

    public function availableLimit(): float
    {
        // O limite comprometido é a soma de todas as faturas (incluindo parcelas futuras)
        // menos o valor que já foi pago.
        $used = $this->invoices()->sum('total_amount') - $this->invoices()->sum('paid_amount');

        return $this->credit_limit - $used;
    }

    public function displayName(): string
    {
        $suffix = $this->last_four_digits ? " •••• {$this->last_four_digits}" : '';

        return $this->name . $suffix;
    }
}
