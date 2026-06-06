<?php

namespace App\Policies;

use App\Models\Notice;
use App\Models\User;
use App\Services\Notice\NoticeService;

/**
 * Admins are handled by the Gate::before super-grant. Here we decide read access
 * for students (only notices targeting them) and teachers (their own notices).
 */
class NoticePolicy
{
    public function view(User $user, Notice $notice): bool
    {
        if ($user->isStudent()) {
            return app(NoticeService::class)->isVisibleTo($notice, $user);
        }

        if ($user->isTeacher()) {
            return $notice->author_id === $user->id;
        }

        return false;
    }
}
