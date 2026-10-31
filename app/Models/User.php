<?php

namespace App\Models;

use Illuminate\Auth\Passwords\CanResetPassword;
use Illuminate\Contracts\Auth\CanResetPassword as CanResetPasswordContract;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements CanResetPasswordContract
{
    use CanResetPassword, HasFactory, Notifiable;

    public const ATTENDEE_ROLES = ['jemaat', 'pemimpin', 'sekretaris'];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'nama',
        'email',
        'password',
        'phone_number',
        'role',
        'status',
        'profile_photo',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isLeaderRole(): bool
    {
        return in_array($this->role, ['pemimpin', 'sekretaris'], true);
    }

    public function detailKomsels(): HasMany
    {
        return $this->hasMany(DetailKomsel::class, 'jemaat_id');
    }

    public function komsels(): BelongsToMany
    {
        return $this->belongsToMany(Komsel::class, 'detail_komsels', 'jemaat_id', 'komsel_id')
            ->withTimestamps();
    }

    public function faces(): HasMany
    {
        return $this->hasMany(Face::class, 'jemaat_id');
    }

    public function kehadirans(): HasMany
    {
        return $this->hasMany(Kehadiran::class, 'jemaat_id');
    }
}
