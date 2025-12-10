<?php

namespace App\Services;

use App\Models\AnalyticsEvent;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;

class AnalyticsLogger
{
    public function log(string $eventType, array $metadata = [], ?string $memeId = null, ?string $sessionId = null): void
    {
        try {
            AnalyticsEvent::create([
                'event_type' => $eventType,
                'meme_id' => $memeId,
                'session_id' => $sessionId,
                'metadata' => $metadata,
                'created_at_ms' => now()->getTimestampMs(),
            ]);
        } catch (\Throwable $throwable) {
            Log::error('Analytics logging failed', [
                'event_type' => $eventType,
                'metadata' => Arr::except($metadata, ['prompt']),
                'error' => $throwable->getMessage(),
            ]);
        }
    }
}
