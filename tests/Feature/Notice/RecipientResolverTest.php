<?php

use App\Enums\EnrollmentStatus;
use App\Enums\NoticeScope;
use App\Models\Batch;
use App\Models\BatchSubject;
use App\Models\Campus;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Notice;
use App\Models\Subject;
use App\Models\User;
use App\Services\Notice\RecipientResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->resolver = app(RecipientResolver::class);
});

/** Enroll a fresh active student into a batch, returning the student. */
function enrolledStudent(Batch $batch, array $studentAttributes = []): User
{
    $student = User::factory()->student()->create($studentAttributes);
    Enrollment::factory()->create([
        'batch_id' => $batch->id,
        'user_id' => $student->id,
        'status' => EnrollmentStatus::Active,
    ]);

    return $student;
}

test('an institute-wide notice reaches every active student and nobody else', function () {
    $batch = Batch::factory()->create();
    $s1 = enrolledStudent($batch);
    $s2 = User::factory()->student()->create();          // active, not enrolled anywhere
    $inactive = User::factory()->student()->inactive()->create();
    User::factory()->teacher()->create();
    User::factory()->admin()->create();

    $notice = Notice::factory()->forScope(NoticeScope::Institute, null)->create();

    $ids = $this->resolver->resolve($notice)->pluck('id');

    expect($ids)->toContain($s1->id, $s2->id)
        ->not->toContain($inactive->id)
        ->and($ids)->toHaveCount(2);
});

test('a batch notice reaches only that batch and never another batch', function () {
    $batchA = Batch::factory()->create();
    $batchB = Batch::factory()->create();

    $inA = enrolledStudent($batchA);
    $inB = enrolledStudent($batchB);

    $notice = Notice::factory()->forScope(NoticeScope::Batch, $batchA->id)->create();

    $ids = $this->resolver->resolve($notice)->pluck('id');

    expect($ids)->toContain($inA->id)
        ->not->toContain($inB->id)
        ->and($ids)->toHaveCount(1);
});

test('a class (batch_subject) notice reaches the owning batch students', function () {
    $batch = Batch::factory()->create();
    $student = enrolledStudent($batch);
    $offering = BatchSubject::factory()->create([
        'batch_id' => $batch->id,
        'subject_id' => Subject::factory()->create(['course_id' => $batch->course_id])->id,
    ]);

    // A student in a different batch must not receive it.
    $otherBatch = Batch::factory()->create();
    enrolledStudent($otherBatch);

    $notice = Notice::factory()->forScope(NoticeScope::BatchSubject, $offering->id)->create();

    $ids = $this->resolver->resolve($notice)->pluck('id');

    expect($ids)->toEqual(collect([$student->id]));
});

test('campus and course scopes resolve through the batch', function () {
    $campus = Campus::factory()->create();
    $course = Course::factory()->create();
    $batch = Batch::factory()->create(['campus_id' => $campus->id, 'course_id' => $course->id]);
    $student = enrolledStudent($batch);

    // Unrelated batch/student on a different campus & course.
    enrolledStudent(Batch::factory()->create());

    $campusNotice = Notice::factory()->forScope(NoticeScope::Campus, $campus->id)->create();
    $courseNotice = Notice::factory()->forScope(NoticeScope::Course, $course->id)->create();

    expect($this->resolver->resolve($campusNotice)->pluck('id'))->toEqual(collect([$student->id]))
        ->and($this->resolver->resolve($courseNotice)->pluck('id'))->toEqual(collect([$student->id]));
});

test('dropped enrollments do not receive batch notices', function () {
    $batch = Batch::factory()->create();
    $dropped = User::factory()->student()->create();
    Enrollment::factory()->create([
        'batch_id' => $batch->id,
        'user_id' => $dropped->id,
        'status' => EnrollmentStatus::Dropped,
    ]);

    $notice = Notice::factory()->forScope(NoticeScope::Batch, $batch->id)->create();

    expect($this->resolver->resolve($notice))->toBeEmpty();
});

test('device tokens omit students without a registered token', function () {
    $batch = Batch::factory()->create();
    enrolledStudent($batch, ['fcm_token' => 'token-1']);
    enrolledStudent($batch, ['fcm_token' => null]);

    $notice = Notice::factory()->forScope(NoticeScope::Batch, $batch->id)->create();

    expect($this->resolver->deviceTokens($notice))->toBe(['token-1']);
});
