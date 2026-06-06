<?php

namespace App\Http\Resources\V1;

use App\Models\McqTest;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Authoring/oversight view of a test (teacher-facing).
 *
 * @mixin McqTest
 */
class McqTestTeacherResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'total_marks' => $this->total_marks,
            'duration_minutes' => $this->duration_minutes,
            'available_from' => $this->available_from?->toIso8601String(),
            'available_to' => $this->available_to?->toIso8601String(),
            'is_published' => $this->is_published,
            'answers_released' => $this->answersReleased(),
            'attempts_count' => $this->whenCounted('attempts'),
        ];
    }
}
