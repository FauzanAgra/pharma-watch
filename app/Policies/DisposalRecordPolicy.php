<?php

namespace App\Policies;

use App\Models\DisposalRecord;
use App\Models\User;

class DisposalRecordPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function quarantine(User $user): bool
    {
        return $user->is_active;
    }

    public function dispose(User $user, DisposalRecord $disposalRecord): bool
    {
        return $user->is_active && $user->isPharmacist();
    }

    public function downloadPdf(User $user, DisposalRecord $disposalRecord): bool
    {
        return $user->is_active && $user->isPharmacist();
    }

    public function viewEvidence(User $user, DisposalRecord $disposalRecord): bool
    {
        return $user->is_active;
    }
}
