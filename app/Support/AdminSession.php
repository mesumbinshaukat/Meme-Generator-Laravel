<?php

namespace App\Support;

class AdminSession
{
    protected static function signature(): string
    {
        $password = config('app.admin_password', env('ADMIN_PASSWORD', 'admin123'));
        $appKey = config('app.key');

        return hash('sha256', $password . '|' . $appKey);
    }

    public static function issueToken(): string
    {
        return self::signature();
    }

    public static function isValid(?string $token): bool
    {
        if (!$token) {
            return false;
        }

        return hash_equals(self::signature(), $token);
    }
}
