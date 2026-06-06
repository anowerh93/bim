<?php

use App\Http\Controllers\Api\V1\AttachmentController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DeviceTokenController;
use App\Http\Controllers\Api\V1\McqTestController;
use App\Http\Controllers\Api\V1\NoticeController;
use App\Http\Controllers\Api\V1\OfferingController;
use App\Http\Controllers\Api\V1\ScheduleController;
use App\Http\Controllers\Api\V1\Teacher\MaterialController as TeacherMaterialController;
use App\Http\Controllers\Api\V1\Teacher\McqTestController as TeacherMcqTestController;
use App\Http\Controllers\Api\V1\Teacher\NoticeController as TeacherNoticeController;
use App\Http\Controllers\Api\V1\Teacher\OfferingController as TeacherOfferingController;
use App\Http\Controllers\Api\V1\Teacher\ScheduleController as TeacherScheduleController;
use App\Http\Middleware\EnsureTeacher;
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
        Route::get('/me', [AuthController::class, 'me'])->name('me');
        Route::get('/user', fn (Request $request) => $request->user())->name('user');

        // FCM device token registration / clear.
        Route::post('/device-token', [DeviceTokenController::class, 'store'])->name('device-token.store');
        Route::delete('/device-token', [DeviceTokenController::class, 'destroy'])->name('device-token.destroy');

        // Student notice feed (enrollment-scoped) + single notice (policy-gated).
        Route::get('/notices', [NoticeController::class, 'index'])->name('notices.index');
        Route::get('/notices/{notice}', [NoticeController::class, 'show'])->name('notices.show');

        // Student timetable (enrollment-scoped).
        Route::get('/schedule', [ScheduleController::class, 'index'])->name('schedule.index');
        Route::get('/schedule/{classSession}', [ScheduleController::class, 'show'])->name('schedule.show');

        // Student classes + their syllabus and materials (policy-gated).
        Route::get('/offerings', [OfferingController::class, 'index'])->name('offerings.index');
        Route::get('/offerings/{batchSubject}/syllabus', [OfferingController::class, 'syllabus'])->name('offerings.syllabus');
        Route::get('/offerings/{batchSubject}/materials', [OfferingController::class, 'materials'])->name('offerings.materials');

        // Private file download — authorized per-attachment in the controller.
        Route::get('/attachments/{attachment}/download', [AttachmentController::class, 'download'])
            ->name('attachments.download');

        // MCQ (student-facing). Answer key is never exposed pre-submission;
        // grading, window and single-attempt are enforced server-side.
        Route::get('/mcq-tests', [McqTestController::class, 'index'])->name('mcq.index');
        Route::get('/mcq-tests/{mcqTest}', [McqTestController::class, 'show'])->name('mcq.show');
        Route::post('/mcq-tests/{mcqTest}/submit', [McqTestController::class, 'submit'])->name('mcq.submit');
        Route::get('/mcq-tests/{mcqTest}/result', [McqTestController::class, 'result'])->name('mcq.result');
        Route::get('/mcq-tests/{mcqTest}/review', [McqTestController::class, 'review'])->name('mcq.review');

        // Teacher authoring API (teachers + admins; per-offering ownership
        // enforced in the services/controllers).
        Route::prefix('teacher')->name('teacher.')->middleware(EnsureTeacher::class)->group(function () {
            Route::get('/offerings', [TeacherOfferingController::class, 'index'])->name('offerings.index');

            Route::get('/notices', [TeacherNoticeController::class, 'index'])->name('notices.index');
            Route::post('/notices', [TeacherNoticeController::class, 'store'])->name('notices.store');

            // Schedule: list/create per offering, update/delete a session.
            Route::get('/offerings/{batchSubject}/sessions', [TeacherScheduleController::class, 'index'])->name('sessions.index');
            Route::post('/offerings/{batchSubject}/sessions', [TeacherScheduleController::class, 'store'])->name('sessions.store');
            Route::put('/sessions/{classSession}', [TeacherScheduleController::class, 'update'])->name('sessions.update');
            Route::delete('/sessions/{classSession}', [TeacherScheduleController::class, 'destroy'])->name('sessions.destroy');

            // Materials: upload to an offering, delete an attachment.
            Route::post('/offerings/{batchSubject}/materials', [TeacherMaterialController::class, 'store'])->name('materials.store');
            Route::delete('/materials/{attachment}', [TeacherMaterialController::class, 'destroy'])->name('materials.destroy');

            // MCQ authoring: build/update, publish, release answers, view results.
            Route::get('/mcq-tests', [TeacherMcqTestController::class, 'index'])->name('mcq.index');
            Route::post('/mcq-tests', [TeacherMcqTestController::class, 'store'])->name('mcq.store');
            Route::put('/mcq-tests/{mcqTest}', [TeacherMcqTestController::class, 'update'])->name('mcq.update');
            Route::post('/mcq-tests/{mcqTest}/publish', [TeacherMcqTestController::class, 'publish'])->name('mcq.publish');
            Route::post('/mcq-tests/{mcqTest}/release-answers', [TeacherMcqTestController::class, 'releaseAnswers'])->name('mcq.release');
            Route::get('/mcq-tests/{mcqTest}/results', [TeacherMcqTestController::class, 'results'])->name('mcq.results');
        });
    });
});
