<?php

use App\Enums\EnrollmentStatus;
use App\Enums\NoticeScope;
use App\Models\Batch;
use App\Models\BatchSubject;
use App\Models\Enrollment;
use App\Models\Notice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

/**
 * A student actively enrolled in one batch, plus that batch's ids.
 *
 * @return array{student: User, batch: Batch, offering: BatchSubject}
 */
function enrolledStudentScenario(): array
{
    $batch = Batch::factory()->create();
    $offering = BatchSubject::factory()->create(['batch_id' => $batch->id]);
    $student = User::factory()->student()->create();
    Enrollment::factory()->create([
        'batch_id' => $batch->id,
        'user_id' => $student->id,
        'status' => EnrollmentStatus::Active,
    ]);

    return compact('student', 'batch', 'offering');
}

test('the feed requires authentication', function () {
    $this->getJson('/api/v1/notices')->assertUnauthorized();
});

test('a teacher cannot use the student feed', function () {
    Sanctum::actingAs(User::factory()->teacher()->create());

    $this->getJson('/api/v1/notices')->assertForbidden();
});

test('the feed returns institute and the students own scopes, never another batch', function () {
    ['student' => $student, 'batch' => $batch, 'offering' => $offering] = enrolledStudentScenario();
    $otherBatch = Batch::factory()->create();

    $institute = Notice::factory()->published()->forScope(NoticeScope::Institute, null)->create();
    $mine = Notice::factory()->published()->forScope(NoticeScope::Batch, $batch->id)->create();
    $course = Notice::factory()->published()->forScope(NoticeScope::Course, $batch->course_id)->create();
    $campus = Notice::factory()->published()->forScope(NoticeScope::Campus, $batch->campus_id)->create();
    $class = Notice::factory()->published()->forScope(NoticeScope::BatchSubject, $offering->id)->create();

    $otherBatchNotice = Notice::factory()->published()->forScope(NoticeScope::Batch, $otherBatch->id)->create();
    $draft = Notice::factory()->forScope(NoticeScope::Institute, null)->create(); // unpublished

    Sanctum::actingAs($student);

    $response = $this->getJson('/api/v1/notices')
        ->assertOk()
        ->assertJsonStructure(['data' => [['id', 'title', 'scope', 'published_at']], 'meta', 'links']);

    $ids = collect($response->json('data'))->pluck('id');

    expect($ids)->toContain($institute->id, $mine->id, $course->id, $campus->id, $class->id)
        ->not->toContain($otherBatchNotice->id)
        ->not->toContain($draft->id)
        ->and($ids)->toHaveCount(5);
});

test('a student can view a single notice that targets them', function () {
    ['student' => $student, 'batch' => $batch] = enrolledStudentScenario();
    $notice = Notice::factory()->published()->forScope(NoticeScope::Batch, $batch->id)->create();

    Sanctum::actingAs($student);

    $this->getJson("/api/v1/notices/{$notice->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $notice->id);
});

test('a student cannot view a notice for another batch', function () {
    ['student' => $student] = enrolledStudentScenario();
    $otherBatch = Batch::factory()->create();
    $notice = Notice::factory()->published()->forScope(NoticeScope::Batch, $otherBatch->id)->create();

    Sanctum::actingAs($student);

    $this->getJson("/api/v1/notices/{$notice->id}")->assertForbidden();
});

test('a student cannot view an unpublished notice even for their batch', function () {
    ['student' => $student, 'batch' => $batch] = enrolledStudentScenario();
    $draft = Notice::factory()->forScope(NoticeScope::Batch, $batch->id)->create();

    Sanctum::actingAs($student);

    $this->getJson("/api/v1/notices/{$draft->id}")->assertForbidden();
});
