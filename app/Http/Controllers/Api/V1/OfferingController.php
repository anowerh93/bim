<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\AttachmentResource;
use App\Http\Resources\V1\OfferingResource;
use App\Http\Resources\V1\SyllabusResource;
use App\Models\BatchSubject;
use App\Services\Academics\ClassAccessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class OfferingController extends Controller
{
    /**
     * The student's classes (subject offerings in their enrolled batches).
     */
    public function index(Request $request, ClassAccessService $classes): AnonymousResourceCollection
    {
        abort_unless($request->user()->isStudent(), 403);

        return OfferingResource::collection($classes->offeringsFor($request->user())->get());
    }

    /**
     * The syllabus (overview + items) for one of the student's classes.
     */
    public function syllabus(BatchSubject $batchSubject): JsonResponse|SyllabusResource
    {
        Gate::authorize('view', $batchSubject);

        $syllabus = $batchSubject->syllabus()->with('items')->first();

        return $syllabus
            ? new SyllabusResource($syllabus)
            : response()->json(['data' => null]);
    }

    /**
     * Downloadable course materials for one of the student's classes.
     */
    public function materials(BatchSubject $batchSubject): AnonymousResourceCollection
    {
        Gate::authorize('view', $batchSubject);

        return AttachmentResource::collection(
            $batchSubject->attachments()->with('uploader')->latest()->get(),
        );
    }
}
