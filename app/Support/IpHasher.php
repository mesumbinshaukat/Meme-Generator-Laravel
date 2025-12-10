<?php

namespace App\Support;

class IpHasher
{
    public static function hash(?string $ip): string
    {
        $ip = $ip ?: 'unknown';

        return substr(hash('sha256', $ip), 0, 32);
    }
}
