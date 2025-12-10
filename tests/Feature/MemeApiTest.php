<?php

namespace Tests\Feature;

use App\Models\Meme;
use App\Models\MemeSession;
use App\Services\AiService;
use App\Services\MemeGenerator;
use App\Services\TemplateLibrary;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Mockery\MockInterface;
use Tests\TestCase;

class MemeApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.rate_limit_max' => 1000,
            'app.rate_limit_window_ms' => 60000,
        ]);
    }

    public function test_generate_text_only_meme(): void
    {
        $this->seedTemplateLibrary();

        $this->mock(AiService::class, function (MockInterface $mock) {
            $mock->shouldReceive('generateCaption')
                ->once()
                ->andReturn('Unit-test caption');

            $mock->shouldReceive('generateMemeIdea')
                ->once()
                ->andReturn([
                    'templateSuggestion' => 'drake',
                    'visualDescription' => 'A funny split panel',
                    'textPlacement' => 'Top/bottom',
                    'styleNotes' => 'Impact font',
                ]);
        });

        $response = $this->postJson('/api/memes/generate', [
            'prompt' => 'Test prompt about deployments',
            'generateImageMode' => false,
            'tone' => 'funny',
            'language' => 'en',
        ]);

        $response->assertOk()
            ->assertJsonPath('textOnly', true)
            ->assertJsonPath('meme.caption', 'Unit-test caption')
            ->assertJsonPath('meme.memeIdea.templateSuggestion', 'drake');

        $this->assertDatabaseHas('memes', [
            'caption' => 'Unit-test caption',
            'template_id' => 'text-only',
        ]);
    }

    public function test_meme_evolution_creates_mutations(): void
    {
        $template = $this->seedTemplateLibrary();

        $session = MemeSession::create([
            'id' => (string) Str::uuid(),
            'created_at_ms' => now()->getTimestampMs(),
            'last_active_ms' => now()->getTimestampMs(),
            'user_agent' => 'PHPUnit',
            'ip_hash' => 'hash',
        ]);

        $meme = Meme::create([
            'id' => (string) Str::uuid(),
            'session_id' => $session->id,
            'template_id' => $template['id'],
            'template_name' => $template['name'],
            'caption' => 'Original caption',
            'alt_text' => 'Original alt',
            'image_url' => '/generated/original.jpg',
            'language' => 'en',
            'tone' => 'funny',
            'metadata' => null,
            'generation_time_ms' => 120,
        ]);

        $mutations = ['First evolved caption', 'Second evolved caption'];

        $this->mock(AiService::class, function (MockInterface $mock) use ($mutations) {
            $mock->shouldReceive('generateMutations')
                ->once()
                ->andReturn($mutations);

            $mock->shouldReceive('generateAltText')
                ->times(count($mutations))
                ->andReturn('alt text');
        });

        $this->mock(MemeGenerator::class, function (MockInterface $mock) use ($mutations) {
            $mock->shouldReceive('generate')
                ->times(count($mutations))
                ->andReturnUsing(fn ($template, $texts, $path) => $path);
        });

        $response = $this->postJson('/api/memes/evolve', [
            'memeId' => $meme->id,
            'mutationType' => 'variation',
        ]);

        $response->assertOk()
            ->assertJsonCount(2, 'mutations')
            ->assertJsonPath('mutations.0.caption', 'First evolved caption');

        $this->assertDatabaseHas('memes', [
            'parent_id' => $meme->id,
            'caption' => 'First evolved caption',
        ]);
    }

    public function test_share_link_creation_and_retrieval(): void
    {
        $session = MemeSession::create([
            'id' => (string) Str::uuid(),
            'created_at_ms' => now()->getTimestampMs(),
            'last_active_ms' => now()->getTimestampMs(),
            'user_agent' => 'PHPUnit',
            'ip_hash' => 'hash',
        ]);

        $meme = Meme::create([
            'id' => (string) Str::uuid(),
            'session_id' => $session->id,
            'template_id' => 'drake',
            'template_name' => 'Drake Hotline',
            'caption' => 'Shareable caption',
            'alt_text' => 'alt text',
            'image_url' => '/generated/shareable.jpg',
            'language' => 'en',
            'tone' => 'funny',
            'metadata' => null,
            'generation_time_ms' => 100,
        ]);

        $createResponse = $this->postJson('/api/share', [
            'memeId' => $meme->id,
            'expiresIn' => 7200,
        ]);

        $createResponse->assertOk()
            ->assertJsonStructure(['shareId', 'expiresAt']);

        $shareId = $createResponse->json('shareId');

        $showResponse = $this->getJson("/api/share/{$shareId}");

        $showResponse->assertOk()
            ->assertJsonPath('meme.id', $meme->id)
            ->assertJsonPath('accessCount', 1);

        $this->assertDatabaseHas('shares', [
            'id' => $shareId,
            'access_count' => 1,
        ]);
    }

    protected function seedTemplateLibrary(): array
    {
        $template = [
            'id' => 'drake',
            'name' => 'Drake Hotline Bling',
            'filename' => 'drake.jpg',
            'width' => 1200,
            'height' => 1200,
            'text_zones' => [
                [
                    'id' => 'top',
                    'x' => 10,
                    'y' => 10,
                    'width' => 80,
                    'height' => 20,
                    'align' => 'center',
                    'valign' => 'top',
                    'max_font_size' => 42,
                    'min_font_size' => 18,
                ],
            ],
            'popularity' => 100,
        ];

        config(['meme-templates' => [$template]]);

        $this->app->forgetInstance(TemplateLibrary::class);
        $this->app->instance(TemplateLibrary::class, new TemplateLibrary());

        return $template;
    }
}
