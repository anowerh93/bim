<?php

namespace App\Http\Resources\V1;

use App\Models\BatchSubject;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A "class" as a student sees it: a subject offered in their batch.
 *
 * @mixin BatchSubject
 */
class OfferingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'subject' => $this->whenLoaded('subject', fn () => $this->subject?->title),
            'batch' => $this->whenLoaded('batch', fn () => $this->batch?->name),
            'teacher' => $this->whenLoaded('teacher', fn () => $this->teacher?->name),
        ];
    }
}
