<?php

namespace App\Http\Controllers\Api\V1\Teacher\Concerns;

use App\Models\BatchSubject;
use App\Models\User;

trait OwnsOffering
{
    /**
     * Abort 403 unless the actor manages the offering (admin, or its teacher).
     */
    protected function assertOwnsOffering(User $actor, BatchSubject $offering): void
    {
        abort_unless($actor->isAdmin() || $offering->teacher_id === $actor->id, 403);
    }
}
