<?php

namespace App\Enums;

enum CreditCardFlag: string
{
    case VISA = 'visa';
    case MASTERCARD = 'mastercard';
    case ELO = 'elo';
    case AMEX = 'amex';
    case HIPERCARD = 'hipercard';
    case OTHER = 'other';

    public function label(): string
    {
        return match ($this) {
            self::VISA => 'Visa',
            self::MASTERCARD => 'Mastercard',
            self::ELO => 'Elo',
            self::AMEX => 'American Express',
            self::HIPERCARD => 'Hipercard',
            self::OTHER => 'Outra',
        };
    }
}
