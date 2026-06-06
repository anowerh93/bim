<?php

use App\Enums\EnrollmentStatus;
use App\Models\BatchSubject;
use App\Models\Enrollment;
use App\Models\McqQuestion;
use App\Models\McqTest;
use App\Models\User;
use App\Services\Mcq\GradingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

/**
 * @return array{student: User, offering: BatchSubject}
 */
function mcqListScenario(): array
{
    $offering = BatchSubject::factory()->create();
    $student = User::factory()->student()->create();
    Enrollment::factory()->create([
        'batch_id' => $offering->batch_id,
        'user_id' => $student->id,
        'status' => EnrollmentStatus::Active,
    ]);

    return compact('student', 'offering');
}

test('the test list is authenticated and student-only', function () {
    $this->getJson('/api/v1/mcq-tests')->assertUnauthorized();

    Sanctum::actingAs(User::factory()->teacher()->create());
    $this->getJson('/api/v1/mcq-tests')->assertForbidden();
});

test('the list shows the students published tests with status, never others or drafts', function () {
    ['student' => $student, 'offering' => $offering] = mcqListScenario();

    $open = McqTest::factory()->availableNow()->create(['batch_subject_id' => $offering->id]);
    $upcoming = McqTest::factory()->upcoming()->create(['batch_subject_id' => $offering->id]);
    $draft = McqTest::factory()->unpublished()->create(['batch_subject_id' => $offering->id]);
    $otherClass = McqTest::factory()->availableNow()->create(); // another batch

    Sanctum::actingAs($student);

    $data = collect($this->getJson('/api/v1/mcq-tests')->assertOk()->json('data'));
    $ids = $data->pluck('id');

    expect($ids)->toContain($open->id, $upcoming->id)
        ->not->toContain($draft->id)
        ->not->toContain($otherClass->id)
        ->and($data->firstWhere('id', $open->id)['status'])->toBe('open')
        ->and($data->firstWhere('id', $upcoming->id)['status'])->toBe('upcoming');
});

test('the list reflects whether the student has attempted, with their score', function () {
    ['student' => $student, 'offering' => $offering] = mcqListScenario();
    $test = McqTest::factory()->availableNow()->create(['batch_subject_id' => $offering->id, 'total_marks' => 1]);
    $q = McqQuestion::factory()->for($test, 'test')->withOptions(3)->create(['marks' => 1]);

    Sanctum::actingAs($student);

    // Before attempting.
    $before = collect($this->getJson('/api/v1/mcq-tests')->json('data'))->firstWhere('id', $test->id);
    expect($before['attempted'])->toBeFalse()->and($before['score'])->toBeNull();

    // Attempt correctly.
    app(GradingService::class)->submit($test, $student, [$q->id => $q->options()->where('is_correct', true)->value('id')]);

    $after = collect($this->getJson('/api/v1/mcq-tests')->json('data'))->firstWhere('id', $test->id);
    expect($after['attempted'])->toBeTrue()->and($after['score'])->toBe(1);
});

test('GET /me returns the authenticated users profile without secrets', function () {
    $this->getJson('/api/v1/me')->assertUnauthorized();

    $student = User::factory()->student()->create();
    Sanctum::actingAs($student);

    $this->getJson('/api/v1/me')
        ->assertOk()
        ->assertJsonPath('data.id', $student->id)
        ->assertJsonPath('data.role', 'student')
        ->assertJsonMissingPath('data.password')
        ->assertJsonMissingPath('data.fcm_token');
});
