<?php

namespace App\Enums;

enum UserRole: string
{
    case SuperUser = 'super_user';
    case Admin = 'admin';
    case Staff = 'staff';
    case Chef = 'chef';

    public function label(): string
    {
        return match ($this) {
            self::SuperUser => 'Super User',
            self::Admin => 'Admin',
            self::Staff => 'Pegawai Biasa',
            self::Chef => 'Koki',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::SuperUser => 'bg-purple-100 text-purple-800 ring-purple-600/20',
            self::Admin => 'bg-amber-100 text-amber-800 ring-amber-600/20',
            self::Staff => 'bg-emerald-100 text-emerald-800 ring-emerald-600/20',
            self::Chef => 'bg-orange-100 text-orange-800 ring-orange-600/20',
        };
    }
}
