<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SearchRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'session_id',
        'matches_count',
        'threshold',
        'ip_address',
        'status',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'matches_count' => 'integer',
            'threshold' => 'float',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
