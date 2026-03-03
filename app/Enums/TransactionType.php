<?php

namespace App\Enums;

enum TransactionType: string
{
    case INCOME = 'income';
    case EXPENSE = 'expense';
    case TRANSFER = 'transfer';
    case CREDIT_CARD_PAYMENT = 'credit_card_payment';

    public function label(): string
    {
        return match ($this) {
            self::INCOME => 'Receita',
            self::EXPENSE => 'Despesa',
            self::TRANSFER => 'Transferência',
            self::CREDIT_CARD_PAYMENT => 'Pagamento de Cartão',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::INCOME => '#22c55e',
            self::EXPENSE => '#ef4444',
            self::TRANSFER => '#3b82f6',
            self::CREDIT_CARD_PAYMENT => '#f59e0b',
        };
    }
}
