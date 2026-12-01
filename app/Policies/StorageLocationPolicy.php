<?php

namespace App\Policies;

use App\Models\StorageLocation;
use App\Models\User;

class StorageLocationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, StorageLocation $storageLocation): bool
    {
        return $user->is_active;
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->isPharmacist();
    }

    public function update(User $user, StorageLocation $storageLocation): bool
    {
        return $user->is_active && $user->isPharmacist();
    }

    public function delete(User $user, StorageLocation $storageLocation): bool
    {
        return $user->is_active && $user->isPharmacist();
    }
}
