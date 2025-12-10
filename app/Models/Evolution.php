<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Evolution extends Model
{
    use HasFactory;

    protected $fillable = [
        'parent_meme_id',
        'child_meme_id',
        'mutation_type',
        'feedback',
        'created_at_ms',
    ];

    protected $casts = [
        'created_at_ms' => 'integer',
    ];

    public function parentMeme(): BelongsTo
    {
        return $this->belongsTo(Meme::class, 'parent_meme_id');
    }

    public function childMeme(): BelongsTo
    {
        return $this->belongsTo(Meme::class, 'child_meme_id');
    }
}
