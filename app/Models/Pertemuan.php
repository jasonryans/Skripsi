<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pertemuan extends Model
{
    use HasFactory;

    protected $fillable = [
        'komsel_id',
        'topik_firman',
        'bahan',
        'tanggal',
        'waktu_mulai',
        'waktu_selesai',
        'persentase_kehadiran',
        'total_hadir',
        'total_peserta',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'waktu_mulai' => 'datetime:H:i:s',
            'waktu_selesai' => 'datetime:H:i:s',
            'persentase_kehadiran' => 'float',
            'total_hadir' => 'integer',
            'total_peserta' => 'integer',
        ];
    }

    public function komsel(): BelongsTo
    {
        return $this->belongsTo(Komsel::class, 'komsel_id');
    }

    public function kehadirans(): HasMany
    {
        return $this->hasMany(Kehadiran::class, 'pertemuan_id');
    }

    public function unknownFaces(): HasMany
    {
        return $this->hasMany(UnknownFace::class, 'pertemuan_id');
    }
}
