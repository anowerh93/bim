<?php

namespace App\Services\Schedule;

use App\Enums\EnrollmentStatus;
use App\Models\BatchSubject;
use App\Models\ClassSession;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;

/**
 * Create/update class sessions for an offering. Guards that the actor owns the
 * offering — the single ownership check reused by Filament and the API, so a
 * teacher can only schedule for their own batch_subjects. Also resolves the
 * student-facing timetable for their enrolled batches.
 */
class ScheduleService
{
    /**
     * @param  array<string, mixed>  $data
     *
     * @throws AuthorizationException
     */
    public function schedule(BatchSubject $offering, User $actor, array $data): ClassSession
    {
        $this->assertOwns($offering, $actor);

        return $offering->classSessions()->create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws AuthorizationException
     */
    public function update(ClassSession $session, User $actor, array $data): ClassSession
    {
        $this->assertOwns($session->batchSubject, $actor);

        $session->update($data);

        return $session;
    }

    /**
     * The actor may manage an offering's schedule if they are an admin, or the
     * teacher assigned to that offering.
     *
     * @throws AuthorizationException
     */
    public function assertOwns(BatchSubject $offering, User $actor): void
    {
        if ($actor->isAdmin()) {
            return;
        }

        if ($actor->isTeacher() && $offering->teacher_id === $actor->id) {
            return;
        }

        throw new AuthorizationException('You do not manage this class.');
    }

    /**
     * Class sessions for a student's actively-enrolled batches, ordered by
     * date/time. Scoped purely by enrollment so a student never sees another
     * batch's timetable.
     *
     * @return Builder<ClassSession>
     */
    public function feedFor(User $student): Builder
    {
        $batchIds = $this->activeBatchIds($student);

        return ClassSession::query()
            ->whereHas('batchSubject', fn (Builder $q) => $q->whereIn('batch_id', $batchIds))
            ->with(['batchSubject.subject', 'batchSubject.batch', 'batchSubject.teacher'])
            ->orderBy('scheduled_date')
            ->orderBy('start_time');
    }

    /**
     * Whether a class session belongs to one of the student's enrolled batches.
     */
    public function isVisibleTo(ClassSession $session, User $student): bool
    {
        return in_array(
            (int) $session->batchSubject->batch_id,
            $this->activeBatchIds($student),
            true,
        );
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
