<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Services\AnalyticsService;
use App\Support\AdminSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AnalyticsController extends Controller
{
    public function __construct(protected AnalyticsService $analytics)
    {
    }

    public function summary(Request $request): JsonResponse
    {
        if (!AdminSession::isValid($request->cookie('admin-session'))) {
            return response()->json(['success' => false, 'error' => 'Unauthorized'], 401);
        }

        $summary = $this->analytics->summary();

        return response()->json([
            'success' => true,
            'data' => $summary,
        ]);
    }
}
