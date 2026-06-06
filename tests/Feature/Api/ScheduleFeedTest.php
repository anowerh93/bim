<?php

use App\Enums\EnrollmentStatus;
use App\Models\Batch;
use App\Models\BatchSubject;
use App\Models\ClassSession;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

/**
 * A student enrolled in one batch, with an offering on it.
 *
 * @return array{student: User, offering: BatchSubject}
 */
function scheduleScenario(): array
{
    $batch = Batch::factory()->create();
    $offering = BatchSubject::factory()->create(['batch_id' => $batch->id]);
    $student = User::factory()->student()->create();
    Enrollment::factory()->create([
        'batch_id' => $batch->id,
        'user_id' => $student->id,
        'status' => EnrollmentStatus::Active,
    ]);

    return compact('student', 'offering');
}

test('the schedule feed requires authentication and is student-only', function () {
    $this->getJson('/api/v1/schedule')->assertUnauthorized();

    Sanctum::actingAs(User::factory()->teacher()->create());
    $this->getJson('/api/v1/schedule')->assertForbidden();
});

test('the feed returns only the students batch sessions, upcoming by default', function () {
    ['student' => $student, 'offering' => $offering] = scheduleScenario();

    $upcoming = ClassSession::factory()->create([
        'batch_subject_id' => $offering->id,
        'scheduled_date' => now()->addDays(3)->toDateString(),
    ]);
    $past = ClassSession::factory()->create([
        'batch_subject_id' => $offering->id,
        'scheduled_date' => now()->subDays(3)->toDateString(),
    ]);

    // Another batch's session must never appear.
    $otherOffering = BatchSubject::factory()->create();
    $otherSession = ClassSession::factory()->create(['batch_subject_id' => $otherOffering->id]);

    Sanctum::actingAs($student);

    $ids = collect($this->getJson('/api/v1/schedule')->assertOk()->json('data'))->pluck('id');

    expect($ids)->toContain($upcoming->id)
        ->not->toContain($past->id)        // upcoming-only by default
        ->not->toContain($otherSession->id);
});

test('passing all=1 includes past sessions', function () {
    ['student' => $student, 'offering' => $offering] = scheduleScenario();
    $past = ClassSession::factory()->create([
        'batch_subject_id' => $offering->id,
        'scheduled_date' => now()->subDays(3)->toDateString(),
    ]);

    Sanctum::actingAs($student);

    $ids = collect($this->getJson('/api/v1/schedule?all=1')->assertOk()->json('data'))->pluck('id');

    expect($ids)->toContain($past->id);
});

test('a student can view a single session in their batch but not another batch', function () {
    ['student' => $student, 'offering' => $offering] = scheduleScenario();
    $mine = ClassSession::factory()->create(['batch_subject_id' => $offering->id]);
    $other = ClassSession::factory()->create(['batch_subject_id' => BatchSubject::factory()->create()->id]);

    Sanctum::actingAs($student);

    $this->getJson("/api/v1/schedule/{$mine->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $mine->id);

    $this->getJson("/api/v1/schedule/{$other->id}")->assertForbidden();
});
