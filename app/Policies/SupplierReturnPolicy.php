<?php

namespace App\Policies;

use App\Models\SupplierReturn;
use App\Models\User;

class SupplierReturnPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function create(User $user): bool
    {
        return $user->is_active;
    }

    public function approve(User $user, SupplierReturn $supplierReturn): bool
    {
        return $user->is_active && $user->isPharmacist();
    }

    public function reject(User $user, SupplierReturn $supplierReturn): bool
    {
        return $user->is_active && $user->isPharmacist();
    }

    public function downloadPdf(User $user, SupplierReturn $supplierReturn): bool
    {
        return $user->is_active && $user->isPharmacist();
    }
}
