<?php

namespace App\Services;

use App\Models\AnalyticsEvent;
use App\Models\Evolution;
use App\Models\Meme;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class AnalyticsService
{
    public function __construct(protected AnalyticsLogger $logger)
    {
    }

    public function summary(): array
    {
        $totalMemes = Meme::count();
        $totalSessions = Meme::query()->distinct('session_id')->count('session_id');
        $totalEvolutions = Evolution::count();
        $totalEvents = AnalyticsEvent::count();

        $successRate = $totalMemes > 0
            ? (Meme::whereNotNull('caption')->count() / $totalMemes) * 100
            : 0;

        $avgGenerationTime = (int) Meme::avg('generation_time_ms');

        $popularTemplates = Meme::selectRaw('template_id, template_name, COUNT(*) as count')
            ->whereNotNull('template_id')
            ->groupBy('template_id', 'template_name')
            ->orderByDesc('count')
            ->limit(6)
            ->get();

        $recentMemes = Meme::orderByDesc('created_at')->limit(10)->get([
            'id', 'caption', 'template_name', 'created_at',
        ]);

        $errorLogs = AnalyticsEvent::whereIn('event_type', ['error', 'api_error'])
            ->orderByDesc('created_at')
            ->limit(20)
            ->get();

        $dailyStats = $this->dailyStats();

        return [
            'totalMemes' => $totalMemes,
            'totalSessions' => $totalSessions,
            'totalEvolutions' => $totalEvolutions,
            'totalEvents' => $totalEvents,
            'successRate' => round($successRate, 2),
            'avgGenerationTime' => $avgGenerationTime,
            'popularTemplates' => $popularTemplates,
            'recentMemes' => $recentMemes,
            'errorLogs' => $errorLogs,
            'dailyStats' => $dailyStats,
        ];
    }

    public function exportCsv(array $summary): string
    {
        $rows = [
            ['Metric', 'Value'],
            ['Total Memes', $summary['totalMemes']],
            ['Total Sessions', $summary['totalSessions']],
            ['Total Evolutions', $summary['totalEvolutions']],
            ['Total Events', $summary['totalEvents']],
            ['Success Rate (%)', $summary['successRate']],
            ['Avg Generation Time (ms)', $summary['avgGenerationTime']],
            [],
            ['Popular Templates'],
        ];

        foreach ($summary['popularTemplates'] as $template) {
            $rows[] = [$template->template_name ?? $template->template_id, $template->count];
        }

        $rows[] = [];
        $rows[] = ['Daily Stats'];
        $rows[] = ['Date', 'Memes', 'Evolutions'];

        foreach ($summary['dailyStats'] as $stat) {
            $rows[] = [$stat['date'], $stat['memes'], $stat['evolutions']];
        }

        return collect($rows)
            ->map(fn ($row) => implode(',', array_map(fn ($value) => '"' . str_replace('"', '""', (string) $value) . '"', $row)))
            ->implode("\n");
    }

    protected function dailyStats(): array
    {
        $stats = [];
        $today = CarbonImmutable::today();

        for ($i = 6; $i >= 0; $i--) {
            $date = $today->copy()->subDays($i)->toDateString();
            $stats[$date] = ['memes' => 0, 'evolutions' => 0];
        }

        Meme::selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->where('created_at', '>=', $today->copy()->subDays(6))
            ->groupBy('date')
            ->get()
            ->each(function ($row) use (&$stats) {
                $stats[$row->date]['memes'] = (int) $row->count;
            });

        Evolution::selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->where('created_at', '>=', $today->copy()->subDays(6))
            ->groupBy('date')
            ->get()
            ->each(function ($row) use (&$stats) {
                $stats[$row->date]['evolutions'] = (int) $row->count;
            });

        return collect($stats)
            ->map(fn ($counts, $date) => [
                'date' => $date,
                'memes' => $counts['memes'],
                'evolutions' => $counts['evolutions'],
            ])
            ->values()
            ->all();
    }
}
