<?php

namespace App\Http\Resources\V1;

use App\Models\ClassSession;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ClassSession
 */
class ClassSessionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'topic' => $this->topic,
            'scheduled_date' => $this->scheduled_date?->toDateString(),
            'start_time' => $this->start_time,
            'end_time' => $this->end_time,
            'room' => $this->room,
            'status' => $this->status->value,
            'subject' => $this->whenLoaded('batchSubject', fn () => $this->batchSubject->subject?->title),
            'batch' => $this->whenLoaded('batchSubject', fn () => $this->batchSubject->batch?->name),
            'teacher' => $this->whenLoaded('batchSubject', fn () => $this->batchSubject->teacher?->name),
        ];
    }
}
