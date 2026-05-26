<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailKomsel extends Model
{
    use HasFactory;

    protected $table = 'detail_komsels';

    public $incrementing = false;

    protected $primaryKey = null;

    protected $fillable = [
        'jemaat_id',
        'komsel_id',
    ];

    public function jemaat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'jemaat_id');
    }

    public function komsel(): BelongsTo
    {
        return $this->belongsTo(Komsel::class, 'komsel_id');
    }
}
