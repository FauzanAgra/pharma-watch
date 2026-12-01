<?php

namespace App\Enums;

enum StorageZone: string
{
    case Ambient = 'ambient';
    case ColdChain = 'cold_chain';
    case Controlled = 'controlled';
    case Quarantine = 'quarantine';

    public function label(): string
    {
        return match ($this) {
            self::Ambient => 'Rak Reguler (15–25°C)',
            self::ColdChain => 'Kulkas Cold Chain (2–8°C)',
            self::Controlled => 'Lemari Khusus',
            self::Quarantine => 'Zona Karantina',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::Ambient => 'Reguler',
            self::ColdChain => 'Cold Chain',
            self::Controlled => 'Khusus',
            self::Quarantine => 'Karantina',
        };
    }
}
