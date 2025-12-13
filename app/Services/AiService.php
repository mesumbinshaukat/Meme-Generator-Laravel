<?php

namespace App\Services;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use GuzzleHttp\Client;
use Throwable;

class AiService
{
    protected Client $client;
    protected ?Client $huggingFaceClient = null;

    public function __construct(protected TemplateLibrary $templateLibrary)
    {
        $this->client = new Client([
            'base_uri' => config('ai.openrouter.base_url'),
            'timeout' => 30,
            'verify' => !app()->isLocal(),
        ]);

        if (config('ai.huggingface.api_key')) {
            $this->huggingFaceClient = new Client([
                'base_uri' => config('ai.huggingface.base_url'),
                'timeout' => 30,
                'verify' => !app()->isLocal(),
            ]);
        }
    }

    public function generateCaption(string $prompt, string $tone = 'funny', string $language = 'en', int $maxLength = 100): string
    {
        $toneInstruction = match($tone) {
            'dark' => 'Use dark humor, existential dread, or ironic detachment.',
            'wholesome' => 'Be genuinely uplifting, cute, or heartwarming.',
            'sarcastic' => 'Be biting, cynical, and use heavy irony.',
            'funny' => 'Use modern internet humor, absurdist takes, or relatable pain. Avoid cringey "boomer" jokes.',
            default => "Match the requested tone: {$tone}"
        };

        $systemPrompt = "You are a top-tier meme creator known for viral content. Create short, punchy, and culturally relevant captions.\nRules:\n- Keep captions under {$maxLength} characters\n- Use internet slang (e.g., 'bro', 'POV', 'real') naturally\n- {$toneInstruction}\n- Language: {$language}\n- NO hashtags, NO emojis, NO explanations.\n- Format: Return ONLY the raw caption text.";
        $userPrompt = "Create a {$tone} meme caption about: {$prompt}";

        $caption = $this->callOpenRouter($systemPrompt, $userPrompt);

        if (!$caption && $this->huggingFaceClient) {
            $caption = $this->callHuggingFace($systemPrompt, $userPrompt);
        }

        if (!$caption) {
            $caption = $this->fallbackCaption($prompt, $tone);
        }

        if (Str::length($caption) > $maxLength) {
            $caption = Str::limit($caption, $maxLength, '');
        }

        return trim($caption, "\"'");
    }

    public function generateMutations(string $caption, ?string $feedback = null, string $mutationType = 'variation', int $count = 3): array
    {
        $mutationPrompts = [
            'variation' => 'Keep the joke but phrase it differently (e.g., higher impact).',
            'tone-shift' => 'Completely flip the vibe (e.g., funny -> dark, or happy -> cynical).',
            'format-change' => 'Change the structure (e.g., from Statement to POV, or Dialogue).',
            'template-swap' => 'Rewrite this to fit a completely different visual context.',
        ];

        $systemPrompt = "You are a meme evolution engine. Remix the following caption into {$count} distinct, high-quality variants.\nOriginal: \"{$caption}\"\nGoal: {$mutationPrompts[$mutationType]}\n" .
            ($feedback ? "Specific Feedback: {$feedback}\n" : '') .
            "Rules:\n- Be creative, don't just swap synonyms.\n- Keep it short and punchy.\n- Return ONLY the {$count} new captions, one per line.";

        $content = $this->callOpenRouter($systemPrompt, 'Generate the mutations now.');

        if (!$content && $this->huggingFaceClient) {
            $content = $this->callHuggingFace($systemPrompt, 'Generate the mutations now.');
        }

        if (!$content) {
            return [$caption];
        }

        $mutations = collect(explode("\n", $content))
            ->map(fn ($line) => trim(preg_replace('/^[\"\'\d\.\-\s]+|[\"\'\s]+$/', '', $line)))
            ->filter()
            ->take($count)
            ->values()
            ->all();

        return $mutations ?: [$caption];
    }

    public function generateMemeIdea(string $prompt, string $caption, string $tone = 'funny'): array
    {
        $systemPrompt = <<<PROMPT
You are a meme design expert. Given a meme caption and context, suggest how to visually present it as a meme.

Respond in strict JSON with keys:
- templateSuggestion (string)
- visualDescription (string)
- textPlacement (string)
- styleNotes (string)
PROMPT;

        $userPrompt = <<<PROMPT
Context: {$prompt}
Caption: "{$caption}"
Tone: {$tone}

Suggest how to present this as a meme.
PROMPT;

        $content = $this->callOpenRouter($systemPrompt, $userPrompt);

        if (!$content && $this->huggingFaceClient) {
            $content = $this->callHuggingFace($systemPrompt, $userPrompt);
        }

        if ($content) {
            $idea = json_decode($content, true);
            if (is_array($idea)) {
                return [
                    'templateSuggestion' => $idea['templateSuggestion'] ?? 'Classic meme format',
                    'visualDescription' => $idea['visualDescription'] ?? 'A relatable visual describing the situation.',
                    'textPlacement' => $idea['textPlacement'] ?? 'Top and bottom split text.',
                    'styleNotes' => $idea['styleNotes'] ?? 'Bold white text with black stroke.',
                ];
            }
        }

        return [
            'templateSuggestion' => $tone === 'funny' ? 'Drake Hotline Bling' : 'Distracted Boyfriend',
            'visualDescription' => "A {$tone} scene that represents {$prompt}.",
            'textPlacement' => 'Split caption across top and bottom of the image.',
            'styleNotes' => 'Use Impact font, white with black outline for readability.',
        ];
    }

    public function generateAltText(string $caption, string $templateName): string
    {
        $prompt = "Template: {$templateName}\nCaption: {$caption}\n\nGenerate alt-text:";
        $systemPrompt = 'Generate concise alt-text for meme images for accessibility. Describe the meme template and caption.';

        $altText = $this->callOpenRouter($systemPrompt, $prompt);

        return $altText ?: "Meme with caption: {$caption}";
    }

    protected function callOpenRouter(string $systemPrompt, string $userPrompt): ?string
    {
        $apiKey = config('ai.openrouter.api_key');
        $model = config('ai.openrouter.model');

        if (!$apiKey || !$model) {
            return null;
        }

        try {
            $response = $this->client->post('chat/completions', [
                'headers' => [
                    'Authorization' => "Bearer {$apiKey}",
                    'Content-Type' => 'application/json',
                    'HTTP-Referer' => config('ai.openrouter.app_url'),
                    'X-Title' => config('app.name', 'EvoMeme AI'),
                ],
                'json' => [
                    'model' => $model,
                    'messages' => [
                        ['role' => 'system', 'content' => $systemPrompt],
                        ['role' => 'user', 'content' => $userPrompt],
                    ],
                    'temperature' => 0.9,
                    'max_tokens' => 300,
                ],
            ]);

            $data = json_decode((string) $response->getBody(), true);
            return Arr::get($data, 'choices.0.message.content');
        } catch (Throwable $exception) {
            Log::warning('OpenRouter call failed', [
                'message' => $exception->getMessage(),
            ]);
            return null;
        }
    }

    protected function callHuggingFace(string $systemPrompt, string $userPrompt): ?string
    {
        if (!$this->huggingFaceClient) {
            return null;
        }

        try {
            $response = $this->huggingFaceClient->post('chat/completions', [
                'headers' => [
                    'Authorization' => 'Bearer ' . config('ai.huggingface.api_key'),
                    'Content-Type' => 'application/json',
                ],
                'json' => [
                    'model' => config('ai.huggingface.model'),
                    'messages' => [
                        ['role' => 'system', 'content' => $systemPrompt],
                        ['role' => 'user', 'content' => $userPrompt],
                    ],
                    'temperature' => 0.9,
                    'max_tokens' => 300,
                ],
            ]);

            $data = json_decode((string) $response->getBody(), true);
            return Arr::get($data, 'choices.0.message.content');
        } catch (Throwable $exception) {
            Log::warning('HuggingFace call failed', [
                'message' => $exception->getMessage(),
            ]);
            return null;
        }
    }

    protected function fallbackCaption(string $prompt, string $tone): string
    {
        $templates = Arr::get(config('ai.fallback.template_messages'), $tone, Arr::get(config('ai.fallback.template_messages'), 'random', []));
        $message = Arr::random($templates);

        return str_replace(':prompt', $prompt, $message);
    }
}
