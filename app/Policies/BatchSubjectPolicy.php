<?php

namespace App\Policies;

use App\Models\BatchSubject;
use App\Models\User;
use App\Services\Academics\ClassAccessService;

/**
 * Admins are handled by Gate::before. A student may view an offering in a batch
 * they're enrolled in; a teacher may view offerings they teach.
 */
class BatchSubjectPolicy
{
    public function view(User $user, BatchSubject $offering): bool
    {
        if ($user->isStudent()) {
            return app(ClassAccessService::class)->isStudentEnrolledIn($offering, $user);
        }

        if ($user->isTeacher()) {
            return $offering->teacher_id === $user->id;
        }

        return false;
    }
}
