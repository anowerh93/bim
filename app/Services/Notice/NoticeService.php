<?php

namespace App\Services\Notice;

use App\Enums\EnrollmentStatus;
use App\Enums\NoticeScope;
use App\Jobs\SendNoticePush;
use App\Models\Batch;
use App\Models\BatchSubject;
use App\Models\Enrollment;
use App\Models\Notice;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Orchestrates notice publication and resolves the student-facing feed — the
 * inverse of RecipientResolver ("which published notices target this student").
 * Authorization for publishing is the caller's responsibility.
 */
class NoticeService
{
    /**
     * Mark a notice published (if it isn't already) and queue the push fan-out.
     * The send NEVER runs inline — it is always dispatched to the queue.
     */
    public function publish(Notice $notice): Notice
    {
        if (! $notice->isPublished()) {
            $notice->forceFill(['published_at' => now()])->save();
        }

        SendNoticePush::dispatch($notice);

        return $notice;
    }

    /**
     * Published notices targeting a student, newest first. Scoped purely by the
     * student's active enrollments so one batch can never see another's notices.
     *
     * @return Builder<Notice>
     */
    public function feedQueryFor(User $student): Builder
    {
        $ids = $this->studentScopeIds($student);

        return Notice::query()
            ->published()
            ->where(function (Builder $query) use ($ids) {
                $query
                    ->where('scope', NoticeScope::Institute->value)
                    ->orWhere(fn (Builder $q) => $q->where('scope', NoticeScope::Batch->value)->whereIn('scope_id', $ids['batch']))
                    ->orWhere(fn (Builder $q) => $q->where('scope', NoticeScope::BatchSubject->value)->whereIn('scope_id', $ids['batch_subject']))
                    ->orWhere(fn (Builder $q) => $q->where('scope', NoticeScope::Course->value)->whereIn('scope_id', $ids['course']))
                    ->orWhere(fn (Builder $q) => $q->where('scope', NoticeScope::Campus->value)->whereIn('scope_id', $ids['campus']));
            })
            ->latest('published_at');
    }

    /**
     * Whether a single published notice is visible to a student.
     */
    public function isVisibleTo(Notice $notice, User $student): bool
    {
        if (! $notice->isPublished()) {
            return false;
        }

        $ids = $this->studentScopeIds($student);

        return match ($notice->scope) {
            NoticeScope::Institute => true,
            NoticeScope::Batch => in_array($notice->scope_id, $ids['batch']),
            NoticeScope::BatchSubject => in_array($notice->scope_id, $ids['batch_subject']),
            NoticeScope::Course => in_array($notice->scope_id, $ids['course']),
            NoticeScope::Campus => in_array($notice->scope_id, $ids['campus']),
        };
    }

    /**
     * The id sets a student's active enrollments expand into, per scope type.
     *
     * @return array{batch: list<int>, batch_subject: list<int>, course: list<int>, campus: list<int>}
     */
    private function studentScopeIds(User $student): array
    {
        $batchIds = Enrollment::query()
            ->where('user_id', $student->id)
            ->where('status', EnrollmentStatus::Active->value)
            ->pluck('batch_id');

        $batches = Batch::query()->whereIn('id', $batchIds)->get(['id', 'campus_id', 'course_id']);

        return [
            'batch' => $batchIds->map(fn ($id) => (int) $id)->all(),
            'batch_subject' => BatchSubject::query()->whereIn('batch_id', $batchIds)
                ->pluck('id')->map(fn ($id) => (int) $id)->all(),
            'course' => $batches->pluck('course_id')->unique()->map(fn ($id) => (int) $id)->values()->all(),
            'campus' => $batches->pluck('campus_id')->unique()->map(fn ($id) => (int) $id)->values()->all(),
        ];
    }
}
