<?php

namespace App\Enums;

enum AccountType: string
{
    case CHECKING = 'checking';
    case SAVINGS = 'savings';
    case CASH = 'cash';
    case DIGITAL_WALLET = 'digital_wallet';

    public function label(): string
    {
        return match ($this) {
            self::CHECKING => 'Conta Corrente',
            self::SAVINGS => 'Poupança',
            self::CASH => 'Dinheiro',
            self::DIGITAL_WALLET => 'Carteira Digital',
        };
    }
}
