<?php

namespace App\Http\Controllers\Api\V1\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Teacher\UploadMaterialRequest;
use App\Http\Resources\V1\AttachmentResource;
use App\Models\Attachment;
use App\Models\BatchSubject;
use App\Services\Material\MaterialService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MaterialController extends Controller
{
    public function __construct(private MaterialService $materials) {}

    /**
     * Upload a course material to one of the teacher's offerings (private disk,
     * randomized name; ownership enforced by MaterialService).
     */
    public function store(UploadMaterialRequest $request, BatchSubject $batchSubject): AttachmentResource
    {
        $attachment = $this->materials->attach(
            file: $request->file('file'),
            attachable: $batchSubject,
            actor: $request->user(),
        );

        return new AttachmentResource($attachment->load('uploader'));
    }

    public function destroy(Attachment $attachment, Request $request): JsonResponse
    {
        $this->materials->delete($attachment, $request->user());

        return response()->json(['message' => 'Material deleted.']);
    }
}
