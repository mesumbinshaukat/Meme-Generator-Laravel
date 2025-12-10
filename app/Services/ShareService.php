<?php

namespace App\Services;

use App\Models\Meme;
use App\Models\ShareLink;
use Illuminate\Support\Str;

class ShareService
{
    public function create(Meme $meme, ?int $expiresIn = null): ShareLink
    {
        $now = now();
        $share = ShareLink::create([
            'id' => Str::uuid()->toString(),
            'meme_id' => $meme->id,
            'created_at_ms' => $now->getTimestampMs(),
            'expires_at_ms' => $expiresIn ? $now->copy()->addSeconds($expiresIn)->getTimestampMs() : null,
            'access_count' => 0,
        ]);

        return $share;
    }

    public function retrieve(string $shareId): ?ShareLink
    {
        $share = ShareLink::with('meme')->find($shareId);

        if (!$share || $share->isExpired()) {
            return null;
        }

        $share->increment('access_count');

        return $share;
    }
}
