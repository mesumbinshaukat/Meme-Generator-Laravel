<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\EvolveMemeRequest;
use App\Models\Meme;
use App\Services\AiService;
use App\Services\AnalyticsLogger;
use App\Services\MemeGenerator;
use App\Services\RateLimiter;
use App\Services\SessionManager;
use App\Services\TemplateLibrary;
use App\Support\IpHasher;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;
use Throwable;

class EvolutionController extends Controller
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

    public function evolve(EvolveMemeRequest $request): JsonResponse
    {
        $startTime = microtime(true);
        $ip = $request->header('x-forwarded-for') ?? $request->ip();
        $ipHash = IpHasher::hash($ip);

        $rate = $this->rateLimiter->check($ipHash, 5, 60000);
        if (!$rate['allowed']) {
            return response()->json([
                'error' => 'Rate limit exceeded',
                'resetAt' => $rate['reset_at']->toIso8601String(),
            ], 429);
        }

        $validated = $request->validated();
        \Illuminate\Support\Facades\Log::info('Evolving meme attempt', ['memeId' => $validated['memeId']]);
        $original = Meme::find($validated['memeId']);

        if (!$original) {
            \Illuminate\Support\Facades\Log::warning('Meme not found for evolution', ['memeId' => $validated['memeId']]);
            return response()->json(['error' => 'Meme not found'], 404);
        }

        // TEXT-ONLY MODE: Skip visual template lookup and image generation entirely for now.
        // We will strictly generate text variations.

        try {
            $mutations = $this->ai->generateMutations(
                $original->caption,
                $validated['feedback'] ?? null,
                $validated['mutationType'] ?? 'variation',
                3
            );

            $session = $this->sessions->getOrCreate($original->session_id, null, null);
            $evolvedMemes = [];

            foreach ($mutations as $mutationCaption) {
                $memeId = (string) Str::uuid();
                
                $meme = Meme::create([
                    'id' => $memeId,
                    'session_id' => $session->id,
                    'parent_id' => $original->id, // Track lineage
                    'template_id' => 'text-only',
                    'template_name' => 'Text Only', 
                    'caption' => $mutationCaption,
                    'image_url' => null, // No image
                    'language' => $original->language,
                    'tone' => $validated['mutationType'] ?? 'variation',
                    'metadata' => [
                        'mutation_type' => $validated['mutationType'],
                        'feedback' => $validated['feedback'] ?? null
                    ],
                    'generation_time_ms' => 0, 
                ]);

                $evolvedMemes[] = [
                    'id' => $meme->id,
                    'imageUrl' => null,
                    'caption' => $meme->caption,
                    'templateId' => 'text-only',
                    'templateName' => 'Text Only',
                    'mutationType' => $validated['mutationType'] ?? 'variation',
                ];
            }

            $this->analytics->log('evolve', [
                'mutationType' => $validated['mutationType'] ?? 'variation',
                'count' => count($mutations),
            ], $original->id, $session->id);

            $response = response()->json([
                'success' => true,
                'textOnly' => true,
                'mutations' => $evolvedMemes,
                'generationTime' => (int) ((microtime(true) - $startTime) * 1000),
            ]);

            $response->headers->set('X-RateLimit-Remaining', (string) $rate['remaining']);

            return $response;
        } catch (Throwable $e) {
            $this->analytics->log('error', [
                'error' => $e->getMessage(),
                'endpoint' => '/api/memes/evolve',
            ], $original->id, $original->session_id);

            report($e);

            return response()->json([
                'error' => 'Failed to evolve meme',
                'message' => app()->hasDebugModeEnabled() ? $e->getMessage() : null,
            ], 500);
        }
    }

    protected function mapTextsToZones(array $template, string $caption): array
    {
        $zones = $template['text_zones'];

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
