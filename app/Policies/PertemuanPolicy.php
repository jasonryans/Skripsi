<?php

namespace App\Policies;

use App\Models\Pertemuan;
use App\Models\User;

class PertemuanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('admin', 'pemimpin', 'sekretaris');
    }

    public function view(User $user, Pertemuan $pertemuan): bool
    {
        return $user->isAdmin()
            || $user->komsels()->whereKey($pertemuan->komsel_id)->exists();
    }

    public function create(User $user): bool
    {
        return $user->hasRole('admin', 'pemimpin', 'sekretaris');
    }

    public function update(User $user, Pertemuan $pertemuan): bool
    {
        return $user->isAdmin()
            || ($user->isLeaderRole() && $user->komsels()->whereKey($pertemuan->komsel_id)->exists());
    }

    public function delete(User $user, Pertemuan $pertemuan): bool
    {
        return $user->isAdmin();
    }
}
