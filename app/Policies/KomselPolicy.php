<?php

namespace App\Policies;

use App\Models\Komsel;
use App\Models\User;

class KomselPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, Komsel $komsel): bool
    {
        return $user->isAdmin() || $user->komsels()->whereKey($komsel->id)->exists();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Komsel $komsel): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Komsel $komsel): bool
    {
        return $user->isAdmin();
    }
}
