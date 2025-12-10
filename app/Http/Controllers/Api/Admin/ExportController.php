<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Services\AnalyticsService;
use App\Support\AdminSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function __construct(protected AnalyticsService $analytics)
    {
    }

    public function export(Request $request): StreamedResponse|JsonResponse
    {
        if (!AdminSession::isValid($request->cookie('admin-session'))) {
            return response()->json(['success' => false, 'error' => 'Unauthorized'], 401);
        }

        $summary = $this->analytics->summary();
        $csv = $this->analytics->exportCsv($summary);

        $filename = 'evomeme-analytics-' . now()->toDateString() . '.csv';

        return response()->streamDownload(function () use ($csv) {
            echo $csv;
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}
