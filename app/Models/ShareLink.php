<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShareLink extends Model
{
    use HasFactory;

    protected $table = 'shares';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'meme_id',
        'created_at_ms',
        'expires_at_ms',
        'access_count',
    ];

    protected $casts = [
        'created_at_ms' => 'integer',
        'expires_at_ms' => 'integer',
        'access_count' => 'integer',
    ];

    public function meme(): BelongsTo
    {
        return $this->belongsTo(Meme::class, 'meme_id');
    }

    public function isExpired(): bool
    {
        return $this->expires_at_ms !== null && $this->expires_at_ms < now()->getTimestampMs();
    }
}
