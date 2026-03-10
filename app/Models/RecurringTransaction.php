<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RecurringTransaction extends Model
{
    protected $fillable = [
        'user_id',
        'account_id',
        'category_id',
        'credit_card_id',
        'type',
        'description',
        'amount',
        'frequency',
        'start_date',
        'next_date',
        'end_date',
        'is_active',
        'notes',
        'tags',
    ];

    protected function casts(): array
    {
        return [
            'type' => \App\Enums\TransactionType::class,
            'amount' => 'decimal:2',
            'start_date' => 'date',
            'next_date' => 'date',
            'end_date' => 'date',
            'is_active' => 'boolean',
            'tags' => 'array',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function account()
    {
        return $this->belongsTo(Account::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function creditCard()
    {
        return $this->belongsTo(CreditCard::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
