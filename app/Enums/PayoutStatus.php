<?php

namespace App\Enums;

enum PayoutStatus: string
{
    case Requested = 'requested';
    case Paid = 'paid';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Requested => 'Menunggu diproses',
            self::Paid => 'Sudah ditransfer',
            self::Rejected => 'Ditolak',
        };
    }
}
