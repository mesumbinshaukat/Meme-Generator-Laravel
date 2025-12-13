<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\GenerateMemeRequest;
use App\Models\Meme;
use App\Services\AiService;
use App\Services\AnalyticsLogger;
use App\Services\MemeGenerator;
use App\Services\RateLimiter;
use App\Services\SessionManager;
use App\Services\TemplateLibrary;
use App\Support\IpHasher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Throwable;

class MemeController extends Controller
{
    public function __construct(
        protected AiService $ai,
        protected MemeGenerator $memeGenerator,
        protected TemplateLibrary $templates,
        protected SessionManager $sessions,
        protected RateLimiter $rateLimiter,
        protected AnalyticsLogger $analytics,
    ) {
    }

    public function generate(GenerateMemeRequest $request): JsonResponse
    {
        $startTime = microtime(true);

        $ip = $request->header('x-forwarded-for') ?? $request->ip();
        $ipHash = IpHasher::hash($ip);
        $rate = $this->rateLimiter->check(
            $ipHash,
            (int) config('app.rate_limit_max', 5),
            (int) config('app.rate_limit_window_ms', 60000),
        );

        if (!$rate['allowed']) {
            return response()->json([
                'error' => 'Rate limit exceeded',
                'resetAt' => $rate['reset_at']->toIso8601String(),
            ], 429);
        }

        $session = $this->sessions->getOrCreate(
            $request->cookie('session_id'),
            $ipHash,
            $request->header('user-agent')
        );

        $validated = $request->validated();
        $templateId = $validated['templateId'] ?? null;
        $template = $templateId
            ? $this->templates->find($templateId)
            : $this->templates->random();

        if (!$template) {
            return response()->json(['error' => 'Template not found'], 404);
        }

        try {
            $caption = $this->ai->generateCaption(
                $validated['prompt'],
                $validated['tone'],
                $validated['language']
            );

            if (!$validated['generateImageMode']) {
                $memeId = (string) Str::uuid();
                $meme = Meme::create([
                    'id' => $memeId,
                    'session_id' => $session->id,
                    'template_id' => 'text-only',
                    'caption' => $caption,
                    'language' => $validated['language'],
                    'tone' => $validated['tone'],
                    'image_url' => null,
                    'metadata' => null,
                    'generation_time_ms' => (int) ((microtime(true) - $startTime) * 1000),
                ]);

                $idea = $this->ai->generateMemeIdea($validated['prompt'], $caption, $validated['tone']);

                $this->analytics->log('generate', [
                    'prompt' => $validated['prompt'],
                    'mode' => 'text-only',
                ], $meme->id, $session->id);

                return response()->json([
                    'success' => true,
                    'textOnly' => true,
                    'meme' => [
                        'id' => $meme->id,
                        'caption' => $caption,
                        'memeIdea' => $idea,
                        'templateId' => 'text-only',
                        'templateName' => 'Text Only',
                        'imageUrl' => null,
                    ],
                    'generationTime' => $meme->generation_time_ms,
                ])->withCookie(cookie(
                    'session_id',
                    $session->id,
                    60 * 24 * 30,
                    path: '/',
                    secure: app()->environment('production'),
                    httpOnly: true,
                    sameSite: 'lax'
                ));
            }

            $texts = $this->mapTextsToZones($template, $caption);
            $memeId = (string) Str::uuid();
            $outputPath = "generated/{$memeId}.jpg";
            $imageUrl = '/' . $this->memeGenerator->generate($template, $texts, $outputPath);

            $meme = Meme::create([
                'id' => $memeId,
                'session_id' => $session->id,
                'template_id' => $template['id'],
                'template_name' => $template['name'],
                'caption' => $caption,
                'alt_text' => $this->ai->generateAltText($caption, $template['name']),
                'image_url' => $imageUrl,
                'language' => $validated['language'],
                'tone' => $validated['tone'],
                'metadata' => ['texts' => $texts],
                'generation_time_ms' => (int) ((microtime(true) - $startTime) * 1000),
            ]);

            $this->analytics->log('generate', [
                'prompt' => $validated['prompt'],
                'template' => $template['id'],
            ], $meme->id, $session->id);

            $response = response()->json([
                'success' => true,
                'meme' => [
                    'id' => $meme->id,
                    'imageUrl' => $meme->image_url,
                    'caption' => $meme->caption,
                    'templateId' => $meme->template_id,
                    'templateName' => $meme->template_name,
                ],
                'generationTime' => $meme->generation_time_ms,
            ]);

            $response->headers->set('X-RateLimit-Remaining', (string) $rate['remaining']);

            return $response->withCookie(cookie(
                'session_id',
                $session->id,
                60 * 24 * 30,
                path: '/',
                secure: app()->environment('production'),
                httpOnly: true,
                sameSite: 'lax'
            ));
        } catch (Throwable $throwable) {
            $this->analytics->log('error', [
                'error' => $throwable->getMessage(),
                'endpoint' => '/api/memes/generate',
            ], null, $session->id);

            report($throwable);

            return response()->json([
                'error' => 'Failed to generate meme',
                'message' => app()->hasDebugModeEnabled() ? $throwable->getMessage() : null,
            ], 500);
        }
    }

    public function stats(): JsonResponse
    {
        $totalMemes = Meme::count();
        $mutations = Meme::whereNotNull('parent_id')->count();
        $avgLatency = Meme::avg('generation_time_ms');

        return response()->json([
            'memes_authored' => $totalMemes,
            'mutations_count' => $mutations,
            'latency' => (int) $avgLatency,
        ]);
    }

    public function history(Request $request): JsonResponse
    {
        $sessionId = $request->cookie('session_id');

        if (!$sessionId) {
            return response()->json(['history' => []]);
        }

        $history = Meme::where('session_id', $sessionId)
            ->latest()
            ->limit(8)
            ->get()
            ->map(function ($meme) {
                return [
                    'id' => $meme->id,
                    'caption' => $meme->caption,
                    'imageUrl' => $meme->image_url,
                    'templateId' => $meme->template_id,
                    'templateName' => $meme->template_name,
                    'createdAt' => $meme->created_at->toIso8601String(),
                ];
            });

        return response()->json(['history' => $history]);
    }

    protected function mapTextsToZones(array $template, string $caption): array
    {
        $zones = Arr::get($template, 'text_zones', []);

        if (count($zones) === 1) {
            return [$zones[0]['id'] => $caption];
        }

        $parts = array_filter(preg_split('/\n+/', $caption) ?: []);
        $texts = [];

        foreach ($zones as $index => $zone) {
            $texts[$zone['id']] = $parts[$index] ?? ($index === 0 ? $caption : '');
        }

        return $texts;
    }
}
