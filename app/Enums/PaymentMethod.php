<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cash = 'cash';
    case Qris = 'qris';
    case Debit = 'debit';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Tunai (Cash)',
            self::Qris => 'QRIS',
            self::Debit => 'Kartu Debit / EDC',
        };
    }
}
