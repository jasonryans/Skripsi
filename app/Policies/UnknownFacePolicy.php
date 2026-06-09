<?php

namespace App\Policies;

use App\Models\UnknownFace;
use App\Models\User;

class UnknownFacePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isLeaderRole();
    }

    public function view(User $user, UnknownFace $unknownFace): bool
    {
        return $user->isLeaderRole()
            && $user->komsels()->whereKey($unknownFace->pertemuan->komsel_id)->exists();
    }
}
