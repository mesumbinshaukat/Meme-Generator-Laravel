<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Meme extends Model
{
    use HasFactory;

    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'session_id',
        'parent_id',
        'template_id',
        'template_name',
        'caption',
        'alt_text',
        'image_url',
        'language',
        'tone',
        'metadata',
        'generation_time_ms',
    ];

    protected $casts = [
        'metadata' => 'array',
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(MemeSession::class, 'session_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Meme::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Meme::class, 'parent_id');
    }

    public function evolutions(): HasMany
    {
        return $this->hasMany(Evolution::class, 'parent_meme_id');
    }
}
