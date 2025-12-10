<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RateLimit extends Model
{
    use HasFactory;

    protected $fillable = [
        'ip_hash',
        'request_count',
        'window_start_ms',
        'blocked_until_ms',
    ];

    protected $primaryKey = 'ip_hash';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $casts = [
        'request_count' => 'integer',
        'window_start_ms' => 'integer',
        'blocked_until_ms' => 'integer',
    ];
}
