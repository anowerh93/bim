<?php

namespace App\Http\Resources\V1;

use App\Models\McqTest;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * List view of a test for a student — availability + their own attempt status.
 * Never includes questions or the answer key.
 *
 * @mixin McqTest
 */
class McqTestSummaryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        // attempts is eager-loaded filtered to this student (0 or 1).
        $attempt = $this->attempts->first();

        return [
            'id' => $this->id,
            'title' => $this->title,
            'total_marks' => $this->total_marks,
            'duration_minutes' => $this->duration_minutes,
            'available_from' => $this->available_from?->toIso8601String(),
            'available_to' => $this->available_to?->toIso8601String(),
            'status' => $this->availabilityStatus(),
            'attempted' => $attempt !== null,
            'score' => $attempt?->score,
            'answers_released' => $this->answersReleased(),
        ];
    }
}
