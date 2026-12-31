<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FaceEmbedding extends Model
{
    use HasFactory;

    protected $fillable = [
        'photo_id',
        'face_index',
        'confidence',
        'bbox',
        'model',
        'embedding',
    ];

    protected function casts(): array
    {
        return [
            'confidence' => 'float',
            'bbox' => 'array',
            'embedding' => 'array',
        ];
    }

    public function photo(): BelongsTo
    {
        return $this->belongsTo(Photo::class);
    }
}
