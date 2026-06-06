<?php

namespace App\Http\Controllers\Api\V1\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\OfferingResource;
use App\Models\BatchSubject;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class OfferingController extends Controller
{
    /**
     * The classes (offerings) the authenticated teacher is assigned to.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $offerings = BatchSubject::query()
            ->where('teacher_id', $request->user()->id)
            ->with(['subject', 'batch', 'teacher'])
            ->get();

        return OfferingResource::collection($offerings);
    }
}
