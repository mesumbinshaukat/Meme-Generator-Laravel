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
        $systemPrompt = "You are a witty meme caption generator. Create short, punchy, and hilarious captions for memes.\nRules:\n- Keep captions under {$maxLength} characters\n- Use internet slang and meme culture references when appropriate\n- Match the requested tone: {$tone}\n- Language: {$language}\n- Format: Return ONLY the caption text, no quotes or explanations";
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
            'variation' => 'Create variations with different wording but same humor',
            'tone-shift' => 'Change the tone while keeping the core message',
            'format-change' => 'Reformat (e.g., add emojis, change structure)',
            'template-swap' => 'Adapt the caption for a different meme template',
        ];

        $systemPrompt = "You are evolving meme captions. Generate {$count} different mutations.\nOriginal caption: \"{$caption}\"\nMutation type: {$mutationPrompts[$mutationType]}\n" .
            ($feedback ? "User feedback: {$feedback}\n" : '') .
            "Return ONLY the {$count} new captions, one per line, no numbering or explanations.";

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
