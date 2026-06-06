<?php

use App\Http\Controllers\Api\V1\AuthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API v1 routes
|--------------------------------------------------------------------------
|
| Everything the mobile app talks to lives under /api/v1. Breaking changes
| go to a future /v2. Only /ping (and later /login) are public; every other
| route requires a valid Sanctum bearer token.
|
*/

Route::prefix('v1')->group(function () {
    // Public health check for the app to confirm it can reach the backend.
    Route::get('/ping', fn () => response()->json([
        'status' => 'ok',
        'service' => 'bim-backend',
        'time' => now()->toIso8601String(),
    ]))->name('ping');

    // Public auth. Login is the only way in — there is no registration route.
    // Strictly throttled per-IP + per-identifier (see AppServiceProvider).
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:login')
        ->name('login');

    // Authenticated routes (Sanctum). Endpoints get added here per slice.
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/user', fn (Request $request) => $request->user())->name('user');
    });
});
