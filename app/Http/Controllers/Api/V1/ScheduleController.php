<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\ClassSessionResource;
use App\Models\ClassSession;
use App\Services\Schedule\ScheduleService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class ScheduleController extends Controller
{
    /**
     * The student's timetable for their enrolled batches. Defaults to upcoming
     * sessions (today onward); pass ?all=1 to include past meetings.
     */
    public function index(Request $request, ScheduleService $schedule): AnonymousResourceCollection
    {
        abort_unless($request->user()->isStudent(), 403);

        $query = $schedule->feedFor($request->user());

        if (! $request->boolean('all')) {
            $query->whereDate('scheduled_date', '>=', now()->toDateString());
        }

        return ClassSessionResource::collection($query->paginate(20));
    }

    public function show(ClassSession $classSession, Request $request): ClassSessionResource
    {
        Gate::authorize('view', $classSession);

        return new ClassSessionResource(
            $classSession->load(['batchSubject.subject', 'batchSubject.batch', 'batchSubject.teacher']),
        );
    }
}
