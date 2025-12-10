<?php

namespace App\Services;

use App\Models\MemeSession;
use Illuminate\Support\Str;
use Carbon\CarbonImmutable;

class SessionManager
{
    public function getOrCreate(?string $sessionId, ?string $ipHash, ?string $userAgent): MemeSession
    {
        if ($sessionId) {
            $session = MemeSession::find($sessionId);
            if ($session) {
                return $this->touch($session);
            }
        }

        $session = new MemeSession([
            'id' => $sessionId ?: Str::uuid()->toString(),
            'created_at_ms' => CarbonImmutable::now()->getTimestampMs(),
            'user_agent' => $userAgent,
            'ip_hash' => $ipHash,
        ]);

        $session->last_active_ms = $session->created_at_ms;
        $session->save();

        return $session;
    }

    public function touch(MemeSession $session): MemeSession
    {
        $session->last_active_ms = CarbonImmutable::now()->getTimestampMs();
        $session->save();

        return $session;
    }
}
