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
        $original = Meme::find($validated['memeId']);

        if (!$original) {
            return response()->json(['error' => 'Meme not found'], 404);
        }

        $template = $this->templates->find($original->template_id);
        if (!$template) {
            return response()->json(['error' => 'Template not found'], 404);
        }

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
                $texts = $this->mapTextsToZones($template, $mutationCaption);
                $memeId = (string) Str::uuid();
                $outputPath = "generated/{$memeId}.jpg";
                $imageUrl = '/' . $this->memeGenerator->generate($template, $texts, $outputPath);

                $meme = Meme::create([
                    'id' => $memeId,
                    'session_id' => $session->id,
                    'parent_id' => $original->id,
                    'template_id' => $template['id'],
                    'template_name' => $template['name'],
                    'caption' => $mutationCaption,
                    'alt_text' => $this->ai->generateAltText($mutationCaption, $template['name']),
                    'image_url' => $imageUrl,
                    'language' => $original->language,
                    'tone' => $validated['mutationType'] ?? 'variation',
                    'metadata' => ['texts' => $texts],
                    'generation_time_ms' => (int) ((microtime(true) - $startTime) * 1000),
                ]);

                $evolvedMemes[] = [
                    'id' => $meme->id,
                    'imageUrl' => $meme->image_url,
                    'caption' => $meme->caption,
                    'mutationType' => $validated['mutationType'] ?? 'variation',
                ];
            }

            $this->analytics->log('evolve', [
                'mutationType' => $validated['mutationType'] ?? 'variation',
                'count' => count($mutations),
            ], $original->id, $session->id);

            $response = response()->json([
                'success' => true,
                'mutations' => $evolvedMemes,
                'generationTime' => (int) ((microtime(true) - $startTime) * 1000),
            ]);

            $response->headers->set('X-RateLimit-Remaining', (string) $rate['remaining']);

            return $response;
        } catch (Throwable $throwable) {
            $this->analytics->log('error', [
                'error' => $throwable->getMessage(),
                'endpoint' => '/api/memes/evolve',
            ], $original->id, $original->session_id);

            report($throwable);

            return response()->json([
                'error' => 'Failed to evolve meme',
                'message' => app()->hasDebugModeEnabled() ? $throwable->getMessage() : null,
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
