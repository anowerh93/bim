<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\SubmitMcqRequest;
use App\Http\Resources\V1\McqTestSummaryResource;
use App\Models\McqTest;
use App\Services\Mcq\GradingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class McqTestController extends Controller
{
    /**
     * Published tests for the student's classes (list view, no questions/key).
     */
    public function index(Request $request, GradingService $grading): AnonymousResourceCollection
    {
        abort_unless($request->user()->isStudent(), 403);

        return McqTestSummaryResource::collection(
            $grading->listForStudent($request->user())->get(),
        );
    }

    /**
     * The test as the student takes it — no answer key, gated to enrolled
     * students while the window is open.
     */
    public function show(McqTest $mcqTest, Request $request, GradingService $grading): JsonResponse
    {
        $grading->assertStudentMayAttempt($mcqTest, $request->user());

        return response()->json(['data' => $grading->studentPayload($mcqTest)]);
    }

    /**
     * Submit answers; the server grades and stores the attempt.
     */
    public function submit(SubmitMcqRequest $request, McqTest $mcqTest, GradingService $grading): JsonResponse
    {
        $attempt = $grading->submit($mcqTest, $request->user(), $request->selections());

        return response()->json([
            'data' => [
                'score' => $attempt->score,
                'total_marks' => $mcqTest->total_marks,
                'submitted_at' => $attempt->submitted_at?->toIso8601String(),
            ],
        ], 201);
    }

    /**
     * The student's own score (no answer key).
     */
    public function result(McqTest $mcqTest, Request $request): JsonResponse
    {
        $attempt = $mcqTest->attempts()->where('user_id', $request->user()->id)->firstOrFail();

        return response()->json([
            'data' => [
                'score' => $attempt->score,
                'total_marks' => $mcqTest->total_marks,
                'submitted_at' => $attempt->submitted_at?->toIso8601String(),
            ],
        ]);
    }

    /**
     * Post-test review with the answer key — only after answers are released.
     */
    public function review(McqTest $mcqTest, Request $request, GradingService $grading): JsonResponse
    {
        abort_unless($mcqTest->answersReleased(), 403, 'Answers have not been released yet.');

        $attempt = $mcqTest->attempts()->where('user_id', $request->user()->id)->firstOrFail();

        return response()->json(['data' => $grading->reviewPayload($mcqTest, $attempt)]);
    }
}
