<?php

namespace App\Services\Academics;

use App\Enums\EnrollmentStatus;
use App\Models\BatchSubject;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Resolves which offerings (classes) a student may see — those in batches they
 * are actively enrolled in. The single scoping check reused by the offerings
 * list, syllabus and materials endpoints.
 */
class ClassAccessService
{
    /**
     * @return Builder<BatchSubject>
     */
    public function offeringsFor(User $student): Builder
    {
        return BatchSubject::query()
            ->whereIn('batch_id', $this->activeBatchIds($student))
            ->with(['subject', 'batch', 'teacher']);
    }

    public function isStudentEnrolledIn(BatchSubject $offering, User $student): bool
    {
        return in_array((int) $offering->batch_id, $this->activeBatchIds($student), true);
    }

    /**
     * @return list<int>
     */
    private function activeBatchIds(User $student): array
    {
        return Enrollment::query()
            ->where('user_id', $student->id)
            ->where('status', EnrollmentStatus::Active->value)
            ->pluck('batch_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }
}
