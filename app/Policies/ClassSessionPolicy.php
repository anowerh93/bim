<?php

namespace App\Policies;

use App\Models\ClassSession;
use App\Models\User;
use App\Services\Schedule\ScheduleService;

/**
 * Admins are handled by Gate::before. A student may view a class session in
 * their enrolled batch; a teacher may view sessions on offerings they teach.
 */
class ClassSessionPolicy
{
    public function view(User $user, ClassSession $session): bool
    {
        if ($user->isStudent()) {
            return app(ScheduleService::class)->isVisibleTo($session, $user);
        }

        if ($user->isTeacher()) {
            return $session->batchSubject->teacher_id === $user->id;
        }

        return false;
    }
}
