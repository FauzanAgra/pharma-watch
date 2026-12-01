<?php

namespace App\Enums;

enum ReturnStatus: string
{
    case Draft = 'draft';
    case Approved = 'approved';
    case Submitted = 'submitted';
    case Completed = 'completed';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Menunggu Approval',
            self::Approved => 'Disetujui Apoteker',
            self::Submitted => 'Dikirim ke PBF',
            self::Completed => 'Selesai Diretur',
            self::Rejected => 'Ditolak',
        };
    }
}
