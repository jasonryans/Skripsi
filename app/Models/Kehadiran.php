<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Kehadiran extends Model
{
    use HasFactory;

    protected $fillable = [
        'pertemuan_id',
        'jemaat_id',
        'status_kehadiran',
        'waktu_kehadiran',
        'evaluasi',
        'confidence_score',
    ];

    protected function casts(): array
    {
        return [
            'waktu_kehadiran' => 'datetime',
            'confidence_score' => 'float',
        ];
    }

    public function pertemuan(): BelongsTo
    {
        return $this->belongsTo(Pertemuan::class, 'pertemuan_id');
    }

    public function jemaat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'jemaat_id');
    }
}
