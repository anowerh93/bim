<?php

namespace App\Services\Enrollment;

use App\Enums\EnrollmentStatus;
use App\Models\Batch;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Domain logic for placing a student into a batch. The single source of truth
 * for "who is enrolled where" — reused by the Filament admin panel and the API.
 */
class EnrollmentService
{
    /**
     * Enroll a student into a batch.
     *
     * Prevents duplicate enrollment (restoring a previously soft-deleted record
     * rather than violating the unique constraint).
     *
     * @throws ValidationException when the user is not a student, or is already
     *                             actively enrolled in the batch.
     */
    public function enroll(
        Batch $batch,
        User $student,
        ?string $rollNo = null,
        EnrollmentStatus $status = EnrollmentStatus::Active,
    ): Enrollment {
        if (! $student->isStudent()) {
            throw ValidationException::withMessages([
                'user_id' => ['Only student accounts can be enrolled in a batch.'],
            ]);
        }

        $existing = Enrollment::withTrashed()
            ->where('batch_id', $batch->id)
            ->where('user_id', $student->id)
            ->first();

        if ($existing && ! $existing->trashed()) {
            throw ValidationException::withMessages([
                'user_id' => ['This student is already enrolled in this batch.'],
            ]);
        }

        if ($existing) {
            $existing->restore();
            $existing->update([
                'roll_no' => $rollNo ?? $existing->roll_no,
                'status' => $status,
            ]);

            return $existing;
        }

        return Enrollment::create([
            'batch_id' => $batch->id,
            'user_id' => $student->id,
            'roll_no' => $rollNo,
            'status' => $status,
        ]);
    }
}
