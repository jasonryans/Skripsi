<?php

namespace App\Providers;

use App\Models\Face;
use App\Models\Kehadiran;
use App\Models\Komsel;
use App\Models\Pertemuan;
use App\Models\UnknownFace;
use App\Models\User;
use App\Policies\FacePolicy;
use App\Policies\KehadiranPolicy;
use App\Policies\KomselPolicy;
use App\Policies\PertemuanPolicy;
use App\Policies\UnknownFacePolicy;
use App\Policies\UserPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Komsel::class, KomselPolicy::class);
        Gate::policy(Pertemuan::class, PertemuanPolicy::class);
        Gate::policy(Kehadiran::class, KehadiranPolicy::class);
        Gate::policy(Face::class, FacePolicy::class);
        Gate::policy(UnknownFace::class, UnknownFacePolicy::class);

        Gate::define('manage-users', fn (User $user) => $user->role === 'admin');
        Gate::define('manage-komsel', fn (User $user) => $user->role === 'admin');
        Gate::define('manage-pertemuan', fn (User $user) => in_array($user->role, ['admin', 'pemimpin', 'sekretaris'], true));
        Gate::define('take-attendance', fn (User $user) => in_array($user->role, ['pemimpin', 'sekretaris'], true));
        Gate::define('register-face', fn (User $user) => in_array($user->role, ['pemimpin', 'sekretaris'], true));
        Gate::define('view-own-attendance', fn (User $user) => $user->role === 'jemaat');
    }
}
