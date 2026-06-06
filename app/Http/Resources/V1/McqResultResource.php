<?php

namespace App\Http\Resources\V1;

use App\Models\McqAttempt;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A single student's result on a test (teacher results view).
 *
 * @mixin McqAttempt
 */
class McqResultResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'attempt_id' => $this->id,
            'student' => $this->whenLoaded('student', fn () => [
                'id' => $this->student->id,
                'name' => $this->student->name,
                'student_id' => $this->student->student_id,
            ]),
            'score' => $this->score,
            'submitted_at' => $this->submitted_at?->toIso8601String(),
        ];
    }
}
