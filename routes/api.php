<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\MemeController;
use App\Http\Controllers\Api\EvolutionController;
use App\Http\Controllers\Api\ShareController;
use App\Http\Controllers\Api\Admin\AuthController;
use App\Http\Controllers\Api\Admin\AnalyticsController;
use App\Http\Controllers\Api\Admin\ExportController;
use App\Http\Controllers\Api\Admin\LogoutController;

Route::prefix('memes')->name('memes.')->group(function () {
    Route::post('generate', [MemeController::class, 'generate'])->name('generate');
    Route::get('stats', [MemeController::class, 'stats'])->name('stats');
    Route::get('history', [MemeController::class, 'history'])->name('history');
    Route::post('evolve', [EvolutionController::class, 'evolve'])->name('evolve');
});

Route::prefix('share')->name('share.')->group(function () {
    Route::post('/', [ShareController::class, 'create'])->name('create');
    Route::get('{shareId}', [ShareController::class, 'show'])->name('show');
});

Route::prefix('admin')->name('admin.')->group(function () {
    Route::post('login', [AuthController::class, 'login'])->name('login');
    Route::post('logout', LogoutController::class)->name('logout');
    Route::get('analytics', [AnalyticsController::class, 'summary'])->name('analytics');
    Route::get('export', [ExportController::class, 'export'])->name('export');
});

Route::get('health', function () {
    return response()->json([
        'status' => 'ok',
        'timestamp' => now()->toISOString(),
    ]);
});
