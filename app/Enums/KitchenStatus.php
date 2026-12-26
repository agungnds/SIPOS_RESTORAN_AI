<?php

namespace App\Enums;

enum KitchenStatus: string
{
    case Pending = 'pending';
    case Preparing = 'preparing';
    case Ready = 'ready';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu',
            self::Preparing => 'Sedang Dimasak',
            self::Ready => 'Selesai Dibuat',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending => 'bg-amber-100 text-amber-900 border-amber-300',
            self::Preparing => 'bg-sky-100 text-sky-900 border-sky-300',
            self::Ready => 'bg-emerald-100 text-emerald-900 border-emerald-300',
        };
    }
}
