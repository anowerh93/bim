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

function mcqTestPayload(BatchSubject $offering): array
{
    return [
        'batch_subject_id' => $offering->id,
        'title' => 'Quiz 1',
        'available_from' => now()->subHour()->toIso8601String(),
        'available_to' => now()->addDay()->toIso8601String(),
        'questions' => [
            [
                'question_text' => 'Q1?',
                'marks' => 2,
                'options' => [
                    ['option_text' => 'A', 'is_correct' => true],
                    ['option_text' => 'B', 'is_correct' => false],
                ],
            ],
        ],
    ];
}

test('a teacher builds a test on their own offering (draft, marks computed)', function () {
    $teacher = User::factory()->teacher()->create();
    $offering = BatchSubject::factory()->create(['teacher_id' => $teacher->id]);

    Sanctum::actingAs($teacher);

    $this->postJson('/api/v1/teacher/mcq-tests', mcqTestPayload($offering))
        ->assertCreated()
        ->assertJsonPath('data.total_marks', 2)
        ->assertJsonPath('data.is_published', false);

    expect(McqTest::sole()->questions()->count())->toBe(1);
});

test('building a test with not exactly one correct option is rejected', function () {
    $teacher = User::factory()->teacher()->create();
    $offering = BatchSubject::factory()->create(['teacher_id' => $teacher->id]);
    $payload = mcqTestPayload($offering);
    $payload['questions'][0]['options'][1]['is_correct'] = true; // two correct

    Sanctum::actingAs($teacher);

    $this->postJson('/api/v1/teacher/mcq-tests', $payload)->assertStatus(422);
    expect(McqTest::count())->toBe(0);
});

test('a teacher cannot build a test on another teachers offering', function () {
    $teacher = User::factory()->teacher()->create();
    $foreign = BatchSubject::factory()->create();

    Sanctum::actingAs($teacher);

    $this->postJson('/api/v1/teacher/mcq-tests', mcqTestPayload($foreign))->assertForbidden();
});

test('a teacher publishes and releases answers on their own test', function () {
    $teacher = User::factory()->teacher()->create();
    $offering = BatchSubject::factory()->create(['teacher_id' => $teacher->id]);
    $test = McqTest::factory()->unpublished()->closed()->create(['batch_subject_id' => $offering->id]);

    Sanctum::actingAs($teacher);

    $this->postJson("/api/v1/teacher/mcq-tests/{$test->id}/publish")
        ->assertOk()->assertJsonPath('data.is_published', true);

    $this->postJson("/api/v1/teacher/mcq-tests/{$test->id}/release-answers")
        ->assertOk()->assertJsonPath('data.answers_released', true);
});

test('a teacher cannot publish another teachers test', function () {
    $teacher = User::factory()->teacher()->create();
    $foreign = McqTest::factory()->unpublished()->create();

    Sanctum::actingAs($teacher);

    $this->postJson("/api/v1/teacher/mcq-tests/{$foreign->id}/publish")->assertForbidden();
});

test('a teacher sees the results roster for their test', function () {
    $teacher = User::factory()->teacher()->create();
    $offering = BatchSubject::factory()->create(['teacher_id' => $teacher->id]);
    $test = McqTest::factory()->availableNow()->create(['batch_subject_id' => $offering->id, 'total_marks' => 1]);
    $q = McqQuestion::factory()->for($test, 'test')->withOptions(3)->create(['marks' => 1]);

    $student = User::factory()->student()->create();
    Enrollment::factory()->create(['batch_id' => $offering->batch_id, 'user_id' => $student->id, 'status' => EnrollmentStatus::Active]);
    app(GradingService::class)->submit($test, $student, [$q->id => $q->options()->where('is_correct', true)->value('id')]);

    Sanctum::actingAs($teacher);

    $this->getJson("/api/v1/teacher/mcq-tests/{$test->id}/results")
        ->assertOk()
        ->assertJsonPath('data.0.student.id', $student->id)
        ->assertJsonPath('data.0.score', 1);
});
