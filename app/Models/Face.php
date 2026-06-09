<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Face extends Model
{
    use HasFactory;

    protected $fillable = [
        'jemaat_id',
        'image_path',
        'embedding_vector',
        'is_primary',
    ];

    protected function casts(): array
    {
        return [
            'embedding_vector' => 'array',
            'is_primary' => 'boolean',
        ];
    }

    public function jemaat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'jemaat_id');
    }
}
