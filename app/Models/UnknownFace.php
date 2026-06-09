<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UnknownFace extends Model
{
    use HasFactory;

    protected $fillable = [
        'pertemuan_id',
        'image_path',
        'top_similarity_score',
        'similarity_scores',
    ];

    protected function casts(): array
    {
        return [
            'top_similarity_score' => 'float',
            'similarity_scores' => 'array',
        ];
    }

    public function pertemuan(): BelongsTo
    {
        return $this->belongsTo(Pertemuan::class, 'pertemuan_id');
    }
}
