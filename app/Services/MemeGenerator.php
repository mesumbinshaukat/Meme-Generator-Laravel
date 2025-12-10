<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Intervention\Image\ImageManager;
use Intervention\Image\Typography\FontFactory;
use Illuminate\Support\Str;
use RuntimeException;

class MemeGenerator
{
    protected ImageManager $image;

    public function __construct()
    {
        $this->image = ImageManager::gd();
    }

    /**
     * @param array<string,mixed> $template
     * @param array<string,string> $texts keyed by text zone id
     */
    public function generate(array $template, array $texts, string $outputRelativePath): string
    {
        $templatePath = storage_path('app/templates/' . $template['filename']);

        if (!file_exists($templatePath)) {
            throw new RuntimeException("Template image not found: {$template['filename']}");
        }

        $image = $this->image->read($templatePath);

        foreach ($template['text_zones'] as $zone) {
            $zoneId = $zone['id'];
            $text = trim($texts[$zoneId] ?? '');

            if ($text === '') {
                continue;
            }

            $this->writeText($image, $text, $template, $zone);
        }

        $outputPath = public_path($outputRelativePath);
        $outputDir = dirname($outputPath);
        if (!is_dir($outputDir)) {
            mkdir($outputDir, 0755, true);
        }

        $image->save($outputPath, quality: 90);

        return $outputRelativePath;
    }

    /**
     * @param array<string,mixed> $template
     * @param array<string,mixed> $zone
     */
    protected function writeText($image, string $text, array $template, array $zone): void
    {
        $maxFont = $zone['max_font_size'] ?? 40;
        $minFont = $zone['min_font_size'] ?? 22;
        $fontSize = $maxFont;

        $wrapped = $this->wrapText($text, 18);

        $image->text($wrapped, $template['width'] * ($zone['x'] / 100), $template['height'] * ($zone['y'] / 100), function (FontFactory $font) use ($zone, $fontSize) {
            $font->filename(resource_path('fonts/arial.ttf'));
            $font->size($fontSize);
            $font->color('#ffffff');
            $font->stroke('#000000', 2);
            $font->align($zone['align'] ?? 'center');
            $font->valign($zone['valign'] ?? 'top');
        });
    }

    protected function wrapText(string $text, int $lineLength = 22): string
    {
        $words = preg_split('/\s+/', $text);
        $lines = [];
        $current = '';

        foreach ($words as $word) {
            $candidate = trim($current . ' ' . $word);
            if (Str::length($candidate) > $lineLength) {
                $lines[] = $current;
                $current = $word;
            } else {
                $current = $candidate;
            }
        }

        if ($current !== '') {
            $lines[] = $current;
        }

        return implode("\n", $lines);
    }
}
