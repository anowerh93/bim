<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Attachment;
use App\Services\Material\MaterialService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentController extends Controller
{
    /**
     * Stream a privately-stored attachment to an authorized user. Files live on
     * a non-public disk and are never reachable by a guessable URL.
     */
    public function download(Request $request, Attachment $attachment, MaterialService $materials): StreamedResponse
    {
        abort_unless($materials->canView($request->user(), $attachment), 403);

        return Storage::disk(MaterialService::DISK)->download($attachment->path, $attachment->original_name);
    }
}
