<?php

namespace App\Enums;

enum UserRole: string
{
    case Pharmacist = 'pharmacist';
    case WarehouseStaff = 'warehouse_staff';

    public function label(): string
    {
        return match ($this) {
            self::Pharmacist => 'Apoteker (Admin)',
            self::WarehouseStaff => 'Staf Gudang (TTK)',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::Pharmacist => 'Apoteker',
            self::WarehouseStaff => 'Staf Gudang',
        };
    }
}
