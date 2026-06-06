<?php

namespace App\Http\Controllers\Api\V1\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Teacher\StoreClassSessionRequest;
use App\Http\Resources\V1\ClassSessionResource;
use App\Models\BatchSubject;
use App\Models\ClassSession;
use App\Services\Schedule\ScheduleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ScheduleController extends Controller
{
    public function __construct(private ScheduleService $schedule) {}

    /**
     * Sessions for one of the teacher's offerings.
     */
    public function index(BatchSubject $batchSubject, Request $request): AnonymousResourceCollection
    {
        $this->schedule->assertOwns($batchSubject, $request->user());

        $sessions = $batchSubject->classSessions()
            ->with(['batchSubject.subject', 'batchSubject.batch', 'batchSubject.teacher'])
            ->orderBy('scheduled_date')
            ->orderBy('start_time')
            ->get();

        return ClassSessionResource::collection($sessions);
    }

    public function store(StoreClassSessionRequest $request, BatchSubject $batchSubject): ClassSessionResource
    {
        $session = $this->schedule->schedule($batchSubject, $request->user(), $request->validated());
        $session->refresh(); // load DB defaults (status) while keeping the 201 created flag

        return new ClassSessionResource($session->load('batchSubject.subject', 'batchSubject.batch', 'batchSubject.teacher'));
    }

    public function update(StoreClassSessionRequest $request, ClassSession $classSession): ClassSessionResource
    {
        $session = $this->schedule->update($classSession, $request->user(), $request->validated());

        return new ClassSessionResource($session->load('batchSubject.subject', 'batchSubject.batch', 'batchSubject.teacher'));
    }

    public function destroy(ClassSession $classSession, Request $request): JsonResponse
    {
        $this->schedule->assertOwns($classSession->batchSubject, $request->user());

        $classSession->delete();

        return response()->json(['message' => 'Class session deleted.']);
    }
}
