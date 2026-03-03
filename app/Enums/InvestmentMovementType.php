<?php

namespace App\Enums;

enum InvestmentMovementType: string
{
    case APORTE = 'aporte';
    case RESGATE = 'resgate';
    case RENDIMENTO = 'rendimento';
    case DIVIDENDO = 'dividendo';
    case JCP = 'jcp';
    case AMORTIZACAO = 'amortizacao';

    public function label(): string
    {
        return match ($this) {
            self::APORTE => 'Aporte',
            self::RESGATE => 'Resgate',
            self::RENDIMENTO => 'Rendimento',
            self::DIVIDENDO => 'Dividendo',
            self::JCP => 'Juros sobre Capital Próprio',
            self::AMORTIZACAO => 'Amortização',
        };
    }

    /**
     * Movimentos que somam ao saldo do investimento.
     */
    public function isCredit(): bool
    {
        return match ($this) {
            self::APORTE, self::RENDIMENTO, self::DIVIDENDO, self::JCP, self::AMORTIZACAO => true,
            self::RESGATE => false,
        };
    }
}
