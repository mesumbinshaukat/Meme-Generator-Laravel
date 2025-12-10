<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MemeSession extends Model
{
    use HasFactory;

    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'created_at_ms',
        'last_active_ms',
        'user_agent',
        'ip_hash',
    ];

    public function memes(): HasMany
    {
        return $this->hasMany(Meme::class, 'session_id');
    }
}
