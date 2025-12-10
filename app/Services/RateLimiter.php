<?php

namespace App\Services;

use App\Models\RateLimit;
use Carbon\CarbonImmutable;

class RateLimiter
{
    public function check(string $identifier, int $maxRequests, int $windowMs): array
    {
        $now = CarbonImmutable::now();
        $rateLimit = RateLimit::query()->firstOrNew(['ip_hash' => $identifier]);

        if ($rateLimit->blocked_until_ms && $rateLimit->blocked_until_ms > $now->getTimestampMs()) {
            return [
                'allowed' => false,
                'remaining' => 0,
                'reset_at' => CarbonImmutable::createFromTimestampMs($rateLimit->blocked_until_ms),
            ];
        }

        if (!$rateLimit->exists || ($rateLimit->window_start_ms + $windowMs) < $now->getTimestampMs()) {
            $rateLimit->request_count = 0;
            $rateLimit->window_start_ms = $now->getTimestampMs();
        }

        $rateLimit->request_count++;

        $allowed = $rateLimit->request_count <= $maxRequests;

        if (!$allowed) {
            $rateLimit->blocked_until_ms = $now->addMilliseconds($windowMs)->getTimestampMs();
        } else {
            $rateLimit->blocked_until_ms = null;
        }

        $rateLimit->save();

        return [
            'allowed' => $allowed,
            'remaining' => max(0, $maxRequests - $rateLimit->request_count),
            'reset_at' => CarbonImmutable::createFromTimestampMs($rateLimit->window_start_ms + $windowMs),
        ];
    }
}
