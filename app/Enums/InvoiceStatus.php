<?php

namespace App\Enums;

enum InvoiceStatus: string
{
    case OPEN = 'open';
    case CLOSED = 'closed';
    case PAID = 'paid';
    case OVERDUE = 'overdue';

    public function label(): string
    {
        return match ($this) {
            self::OPEN => 'Aberta',
            self::CLOSED => 'Fechada',
            self::PAID => 'Paga',
            self::OVERDUE => 'Vencida',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::OPEN => '#3b82f6',
            self::CLOSED => '#f59e0b',
            self::PAID => '#22c55e',
            self::OVERDUE => '#ef4444',
        };
    }
}
