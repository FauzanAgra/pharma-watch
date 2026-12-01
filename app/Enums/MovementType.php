<?php

namespace App\Enums;

enum MovementType: string
{
    case In = 'in';
    case OutFefo = 'out_fefo';
    case ReturnOut = 'return_out';
    case QuarantineMove = 'quarantine_move';
    case DisposalOut = 'disposal_out';
    case Adjustment = 'adjustment';

    public function label(): string
    {
        return match ($this) {
            self::In => 'Penerimaan (IN)',
            self::OutFefo => 'Pengeluaran FEFO',
            self::ReturnOut => 'Retur ke PBF',
            self::QuarantineMove => 'Pindah Karantina',
            self::DisposalOut => 'Pemusnahan',
            self::Adjustment => 'Penyesuaian',
        };
    }
}
