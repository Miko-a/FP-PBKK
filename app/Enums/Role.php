<?php

namespace App\Enums;

enum Role: string
{
    case Pembeli = 'pembeli';
    case Penjual = 'penjual';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Pembeli => 'Pembeli',
            self::Penjual => 'Penjual',
            self::Admin => 'Super Admin',
        };
    }
}
