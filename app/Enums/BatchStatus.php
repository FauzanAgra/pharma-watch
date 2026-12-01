<?php

namespace App\Enums;

enum BatchStatus: string
{
    case Active = 'active';
    case Depleted = 'depleted';
    case Quarantined = 'quarantined';
    case Returned = 'returned';
    case Disposed = 'disposed';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Aktif',
            self::Depleted => 'Habis',
            self::Quarantined => 'Karantina',
            self::Returned => 'Diretur',
            self::Disposed => 'Dimusnahkan',
        };
    }
}
