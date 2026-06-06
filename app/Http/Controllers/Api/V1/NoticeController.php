<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\NoticeResource;
use App\Models\Notice;
use App\Services\Notice\NoticeService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class NoticeController extends Controller
{
    /**
     * The authenticated student's notice feed — institute-wide plus anything
     * targeting a batch/course/campus/class they're actively enrolled in.
     */
    public function index(Request $request, NoticeService $notices): AnonymousResourceCollection
    {
        abort_unless($request->user()->isStudent(), 403);

        $feed = $notices->feedQueryFor($request->user())
            ->with('author')
            ->paginate(15);

        return NoticeResource::collection($feed);
    }

    public function show(Notice $notice, Request $request): NoticeResource
    {
        Gate::authorize('view', $notice);

        return new NoticeResource($notice->load('author'));
    }
}
