<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Komsel extends Model
{
    use HasFactory;

    protected $fillable = [
        'nama_komsel',
        'wilayah',
        'status',
    ];

    public function detailKomsels(): HasMany
    {
        return $this->hasMany(DetailKomsel::class, 'komsel_id');
    }

    public function jemaats(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'detail_komsels', 'komsel_id', 'jemaat_id')
            ->withTimestamps();
    }

    public function pertemuans(): HasMany
    {
        return $this->hasMany(Pertemuan::class, 'komsel_id');
    }
}
