<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ShareMemeRequest;
use App\Models\Meme;
use App\Services\ShareService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;

class ShareController extends Controller
{
    public function __construct(protected ShareService $shareService)
    {
    }

    public function create(ShareMemeRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $meme = Meme::find($validated['memeId']);

        if (!$meme) {
            return response()->json(['error' => 'Meme not found'], 404);
        }

        $share = $this->shareService->create($meme, $validated['expiresIn'] ?? null);

        return response()->json([
            'success' => true,
            'shareId' => $share->id,
            'expiresAt' => $this->formatExpiry($share->expires_at_ms),
        ]);
    }

    public function show(string $shareId): JsonResponse
    {
        $share = $this->shareService->retrieve($shareId);

        if (!$share) {
            return response()->json(['error' => 'Share link expired or not found'], 404);
        }

        return response()->json([
            'success' => true,
            'meme' => [
                'id' => $share->meme->id,
                'imageUrl' => $share->meme->image_url,
                'caption' => $share->meme->caption,
                'templateId' => $share->meme->template_id,
                'templateName' => $share->meme->template_name,
                'altText' => $share->meme->alt_text,
            ],
            'accessCount' => $share->access_count,
            'expiresAt' => $this->formatExpiry($share->expires_at_ms),
        ]);
    }

    protected function formatExpiry(?int $timestampMs): ?string
    {
        if (!$timestampMs) {
            return null;
        }

        return CarbonImmutable::createFromTimestampMs($timestampMs)->toIso8601String();
    }
}
