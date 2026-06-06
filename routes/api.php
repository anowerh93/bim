<?php

use App\Http\Controllers\Api\V1\AttachmentController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\McqTestController;
use App\Http\Controllers\Api\V1\NoticeController;
use App\Http\Controllers\Api\V1\ScheduleController;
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

        // Student notice feed (enrollment-scoped) + single notice (policy-gated).
        Route::get('/notices', [NoticeController::class, 'index'])->name('notices.index');
        Route::get('/notices/{notice}', [NoticeController::class, 'show'])->name('notices.show');

        // Student timetable (enrollment-scoped).
        Route::get('/schedule', [ScheduleController::class, 'index'])->name('schedule.index');
        Route::get('/schedule/{classSession}', [ScheduleController::class, 'show'])->name('schedule.show');

        // Private file download — authorized per-attachment in the controller.
        Route::get('/attachments/{attachment}/download', [AttachmentController::class, 'download'])
            ->name('attachments.download');

        // MCQ (student-facing). Answer key is never exposed pre-submission;
        // grading, window and single-attempt are enforced server-side.
        Route::get('/mcq-tests/{mcqTest}', [McqTestController::class, 'show'])->name('mcq.show');
        Route::post('/mcq-tests/{mcqTest}/submit', [McqTestController::class, 'submit'])->name('mcq.submit');
        Route::get('/mcq-tests/{mcqTest}/result', [McqTestController::class, 'result'])->name('mcq.result');
        Route::get('/mcq-tests/{mcqTest}/review', [McqTestController::class, 'review'])->name('mcq.review');
    });
});
