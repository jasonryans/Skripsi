<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class UnknownFace extends Model
{
    use HasFactory;

    protected $fillable = [
        'pertemuan_id',
        'registered_user_id',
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

    /**
     * URL gambar untuk ditampilkan di browser. Jika image_path menunjuk ke bucket
     * MinIO/S3 yang dikonfigurasi, dibuat presigned URL sementara karena bucket tidak publik.
     */
    protected function imageUrl(): Attribute
    {
        return Attribute::get(function (): ?string {
            $bucket = config('filesystems.disks.s3.bucket');
            $path = parse_url((string) $this->image_path, PHP_URL_PATH) ?: '';

            if (! $bucket || ! config('filesystems.disks.s3.key') || ! str_starts_with($path, "/{$bucket}/")) {
                return $this->image_path;
            }

            return Storage::disk('s3')->temporaryUrl(Str::after($path, "/{$bucket}/"), now()->addMinutes(10));
        });
    }

    public function pertemuan(): BelongsTo
    {
        return $this->belongsTo(Pertemuan::class, 'pertemuan_id');
    }

    public function registeredUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_user_id');
    }
}
