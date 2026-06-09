<?php

namespace App\Policies;

use App\Models\Kehadiran;
use App\Models\User;

class KehadiranPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('admin', 'pemimpin', 'sekretaris', 'jemaat');
    }

    public function view(User $user, Kehadiran $kehadiran): bool
    {
        return $user->isAdmin()
            || $kehadiran->jemaat_id === $user->id
            || $user->komsels()->whereKey($kehadiran->pertemuan->komsel_id)->exists();
    }

    public function create(User $user): bool
    {
        return $user->isLeaderRole();
    }

    public function update(User $user, Kehadiran $kehadiran): bool
    {
        return $user->isLeaderRole()
            && $user->komsels()->whereKey($kehadiran->pertemuan->komsel_id)->exists();
    }
}
