<?php

namespace App\Services;

use Illuminate\Support\Collection;

class TemplateLibrary
{
    protected Collection $templates;

    public function __construct()
    {
        $this->templates = collect(config('meme-templates', []));
    }

    public function all(): Collection
    {
        return $this->templates;
    }

    public function find(string $templateId): ?array
    {
        return $this->templates->first(fn ($template) => $template['id'] === $templateId);
    }

    public function random(): ?array
    {
        $totalPopularity = $this->templates->sum('popularity');

        if ($totalPopularity <= 0) {
            return $this->templates->random();
        }

        $random = mt_rand(0, $totalPopularity);

        foreach ($this->templates as $template) {
            $random -= $template['popularity'];
            if ($random <= 0) {
                return $template;
            }
        }

        return $this->templates->shuffle()->first();
    }
}
