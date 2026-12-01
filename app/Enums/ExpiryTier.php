<?php

namespace App\Enums;

enum ExpiryTier: string
{
    case Expired = 'expired';
    case Critical = 'critical';
    case Warning = 'warning';
    case Safe = 'safe';

    public function label(): string
    {
        return match ($this) {
            self::Expired => 'Expired',
            self::Critical => 'Kritis (< 6 Bln)',
            self::Warning => 'Waspada (6–12 Bln)',
            self::Safe => 'Aman (> 12 Bln)',
        };
    }

    public function severity(): int
    {
        return match ($this) {
            self::Expired => 4,
            self::Critical => 3,
            self::Warning => 2,
            self::Safe => 1,
        };
    }

    public function badgeKey(): string
    {
        return $this->value;
    }
}
