<?php

namespace App\Http\Controllers\Api\V1\Teacher;

use App\Http\Controllers\Api\V1\Teacher\Concerns\OwnsOffering;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Teacher\StoreMcqTestRequest;
use App\Http\Resources\V1\McqResultResource;
use App\Http\Resources\V1\McqTestTeacherResource;
use App\Models\BatchSubject;
use App\Models\McqTest;
use App\Services\Mcq\McqService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class McqTestController extends Controller
{
    use OwnsOffering;

    public function __construct(private McqService $mcq) {}

    /**
     * Tests on the teacher's offerings.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $tests = McqTest::query()
            ->whereHas('batchSubject', fn ($q) => $q->where('teacher_id', $request->user()->id))
            ->withCount('attempts')
            ->latest('available_from')
            ->get();

        return McqTestTeacherResource::collection($tests);
    }

    public function store(StoreMcqTestRequest $request): McqTestTeacherResource
    {
        $offering = BatchSubject::findOrFail($request->validated('batch_subject_id'));
        $this->assertOwnsOffering($request->user(), $offering);

        $test = $this->mcq->create($request->validated(), $request->user());

        return new McqTestTeacherResource($test);
    }

    public function update(StoreMcqTestRequest $request, McqTest $mcqTest): McqTestTeacherResource
    {
        $this->assertOwnsOffering($request->user(), $mcqTest->batchSubject);

        $this->mcq->update($mcqTest, $request->validated());

        return new McqTestTeacherResource($mcqTest->refresh());
    }

    public function publish(McqTest $mcqTest, Request $request): McqTestTeacherResource
    {
        $this->assertOwnsOffering($request->user(), $mcqTest->batchSubject);

        return new McqTestTeacherResource($this->mcq->publish($mcqTest));
    }

    public function releaseAnswers(McqTest $mcqTest, Request $request): McqTestTeacherResource
    {
        $this->assertOwnsOffering($request->user(), $mcqTest->batchSubject);

        return new McqTestTeacherResource($this->mcq->releaseAnswers($mcqTest));
    }

    /**
     * The roster of attempts/scores for a test the teacher owns.
     */
    public function results(McqTest $mcqTest, Request $request): AnonymousResourceCollection
    {
        $this->assertOwnsOffering($request->user(), $mcqTest->batchSubject);

        return McqResultResource::collection(
            $mcqTest->attempts()->with('student')->orderByDesc('score')->get(),
        );
    }
}
