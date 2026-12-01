<?php

namespace App\Enums;

enum DisposalStatus: string
{
    case Quarantined = 'quarantined';
    case Disposed = 'disposed';

    public function label(): string
    {
        return match ($this) {
            self::Quarantined => 'Dalam Karantina',
            self::Disposed => 'Sudah Dimusnahkan',
        };
    }
}
