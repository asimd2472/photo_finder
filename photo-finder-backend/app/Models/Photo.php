<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Photo extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid',
        'google_drive_file_id',
        'name',
        'mime_type',
        'size',
        'drive_path',
        'thumbnail_url',
        'content_hash',
        'status',
        'face_count',
        'indexed_at',
        'error_message',
        'google_drive_connection_id',
    ];

    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'face_count' => 'integer',
            'indexed_at' => 'datetime',
        ];
    }

    public function faceEmbeddings(): HasMany
    {
        return $this->hasMany(FaceEmbedding::class);
    }

    public function googleDriveConnection(): BelongsTo
    {
        return $this->belongsTo(GoogleDriveConnection::class);
    }
}
