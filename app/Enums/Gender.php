<?php

namespace App\Enums;

enum Gender: string
{
    case Men = 'men';
    case Women = 'women';
    case Unisex = 'unisex';

    public function label(): string
    {
        return match ($this) {
            self::Men => 'Pria',
            self::Women => 'Wanita',
            self::Unisex => 'Unisex',
        };
    }
}
