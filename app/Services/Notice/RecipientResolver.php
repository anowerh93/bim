<?php

namespace App\Services\Notice;

use App\Enums\EnrollmentStatus;
use App\Enums\NoticeScope;
use App\Enums\Role;
use App\Enums\UserStatus;
use App\Models\Batch;
use App\Models\Notice;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Resolves a notice's scope into the exact set of recipient students. The
 * single source of truth for "who gets this" — reused by the publish flow and
 * the push job, so the feed and the notification can never disagree.
 *
 * Only active students with an active enrollment in a matching batch are
 * included; teachers, admins, inactive accounts and dropped enrollments never
 * receive a notice.
 */
class RecipientResolver
{
    /**
     * @return Collection<int, User>
     */
    public function resolve(Notice $notice): Collection
    {
        $students = User::query()
            ->where('role', Role::Student->value)
            ->where('status', UserStatus::Active->value);

        if ($notice->scope === NoticeScope::Institute) {
            return $students->get();
        }

        $students->whereHas('enrollments', function (Builder $enrollment) use ($notice) {
            $enrollment
                ->where('status', EnrollmentStatus::Active->value)
                ->whereHas('batch', fn (Builder $batch) => $this->matchBatch($batch, $notice));
        });

        return $students->get();
    }

    /**
     * Device tokens for everyone the notice targets, omitting users without one.
     *
     * @return list<string>
     */
    public function deviceTokens(Notice $notice): array
    {
        return $this->resolve($notice)
            ->pluck('fcm_token')
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Constrain the batch query to those matching the notice's target.
     *
     * @param  Builder<Batch>  $batch
     */
    private function matchBatch(Builder $batch, Notice $notice): void
    {
        match ($notice->scope) {
            NoticeScope::Campus => $batch->where('campus_id', $notice->scope_id),
            NoticeScope::Course => $batch->where('course_id', $notice->scope_id),
            NoticeScope::Batch => $batch->whereKey($notice->scope_id),
            NoticeScope::BatchSubject => $batch->whereHas(
                'batchSubjects',
                fn (Builder $bs) => $bs->whereKey($notice->scope_id),
            ),
            // Institute is handled before we get here; anything else matches nobody.
            default => $batch->whereRaw('1 = 0'),
        };
    }
}
