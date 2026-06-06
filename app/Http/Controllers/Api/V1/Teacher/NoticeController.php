<?php

namespace App\Http\Controllers\Api\V1\Teacher;

use App\Enums\NoticeScope;
use App\Http\Controllers\Api\V1\Teacher\Concerns\OwnsOffering;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Teacher\StoreNoticeRequest;
use App\Http\Resources\V1\NoticeResource;
use App\Models\BatchSubject;
use App\Models\Notice;
use App\Services\Notice\NoticeService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class NoticeController extends Controller
{
    use OwnsOffering;

    /**
     * Notices this teacher has authored.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $notices = Notice::query()
            ->where('author_id', $request->user()->id)
            ->with('author')
            ->latest('published_at')
            ->paginate(15);

        return NoticeResource::collection($notices);
    }

    /**
     * Post a class notice (scoped to one of the teacher's offerings) and publish
     * it — which queues the push fan-out to that class.
     */
    public function store(StoreNoticeRequest $request, NoticeService $notices): NoticeResource
    {
        $offering = BatchSubject::findOrFail($request->validated('batch_subject_id'));
        $this->assertOwnsOffering($request->user(), $offering);

        $notice = Notice::create([
            'author_id' => $request->user()->id,
            'title' => $request->validated('title'),
            'body' => $request->validated('body'),
            'scope' => NoticeScope::BatchSubject,
            'scope_id' => $offering->id,
        ]);

        $notices->publish($notice);

        return new NoticeResource($notice->load('author'));
    }
}
