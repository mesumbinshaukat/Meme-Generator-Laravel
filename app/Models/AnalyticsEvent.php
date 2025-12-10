<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AnalyticsEvent extends Model
{
    use HasFactory;

    protected $table = 'analytics';

    protected $fillable = [
        'event_type',
        'meme_id',
        'session_id',
        'metadata',
        'created_at_ms',
    ];

    protected $casts = [
        'metadata' => 'array',
        'created_at_ms' => 'integer',
    ];
}
