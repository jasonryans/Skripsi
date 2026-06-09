<?php

namespace App\Support;

use App\Models\User;

class RoleRoute
{
    public static function base(User $user): string
    {
        return match ($user->role) {
            'admin' => 'admin',
            'pemimpin' => 'pemimpin',
            'sekretaris' => 'sekretaris',
            default => 'jemaat',
        };
    }

    public static function dashboard(User $user): string
    {
        return self::base($user).'.dashboard';
    }
}
