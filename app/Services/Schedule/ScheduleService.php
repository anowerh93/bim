<?php

namespace App\Services\Schedule;

use App\Models\BatchSubject;
use App\Models\ClassSession;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Create/update class sessions for an offering. Guards that the actor owns the
 * offering — the single ownership check reused by Filament and the API, so a
 * teacher can only schedule for their own batch_subjects.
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
}
