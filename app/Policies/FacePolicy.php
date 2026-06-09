<?php

namespace App\Policies;

use App\Models\Face;
use App\Models\User;

class FacePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isLeaderRole();
    }

    public function view(User $user, Face $face): bool
    {
        return $user->isAdmin()
            || $user->komsels()->whereHas('jemaats', fn ($query) => $query->whereKey($face->jemaat_id))->exists()
            || $face->jemaat_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->isLeaderRole();
    }

    public function delete(User $user, Face $face): bool
    {
        return $user->isLeaderRole()
            && $user->komsels()->whereHas('jemaats', fn ($query) => $query->whereKey($face->jemaat_id))->exists();
    }
}
