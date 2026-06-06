<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

// Reuses the mcqScenario()/correctOptionId() helpers defined in GradingTest.php.

test('GET test as an enrolled student returns questions without the answer key', function () {
    ['test' => $test, 'student' => $student] = mcqScenario();

    Sanctum::actingAs($student);

    $response = $this->getJson("/api/v1/mcq-tests/{$test->id}")
        ->assertOk()
        ->assertJsonStructure(['data' => ['id', 'questions' => [['id', 'question_text', 'options' => [['id', 'option_text']]]]]]);

    expect($response->getContent())->not->toContain('is_correct');
});

test('GET test before the window opens is rejected', function () {
    ['test' => $test, 'student' => $student] = mcqScenario();
    $test->update(['available_from' => now()->addDay(), 'available_to' => now()->addDays(2)]);

    Sanctum::actingAs($student);

    $this->getJson("/api/v1/mcq-tests/{$test->id}")->assertStatus(422);
});

test('GET test as a non-enrolled student is forbidden', function () {
    ['test' => $test] = mcqScenario();

    Sanctum::actingAs(User::factory()->student()->create());

    $this->getJson("/api/v1/mcq-tests/{$test->id}")->assertForbidden();
});

test('submitting answers grades on the server and ignores any client-sent score', function () {
    ['test' => $test, 'student' => $student, 'q1' => $q1, 'q2' => $q2] = mcqScenario();

    Sanctum::actingAs($student);

    $this->postJson("/api/v1/mcq-tests/{$test->id}/submit", [
        'score' => 999, // must be ignored
        'answers' => [
            ['question_id' => $q1->id, 'option_id' => correctOptionId($q1)],
            ['question_id' => $q2->id, 'option_id' => correctOptionId($q2)],
        ],
    ])
        ->assertCreated()
        ->assertJsonPath('data.score', 2)
        ->assertJsonPath('data.total_marks', 2);
});

test('submitting twice via the API returns a validation error', function () {
    ['test' => $test, 'student' => $student, 'q1' => $q1] = mcqScenario();

    Sanctum::actingAs($student);

    $payload = ['answers' => [['question_id' => $q1->id, 'option_id' => correctOptionId($q1)]]];

    $this->postJson("/api/v1/mcq-tests/{$test->id}/submit", $payload)->assertCreated();
    $this->postJson("/api/v1/mcq-tests/{$test->id}/submit", $payload)->assertStatus(422);
});

test('submitting after the window closes returns a validation error', function () {
    ['test' => $test, 'student' => $student, 'q1' => $q1] = mcqScenario();
    $test->update(['available_from' => now()->subDays(2), 'available_to' => now()->subDay()]);

    Sanctum::actingAs($student);

    $this->postJson("/api/v1/mcq-tests/{$test->id}/submit", [
        'answers' => [['question_id' => $q1->id, 'option_id' => correctOptionId($q1)]],
    ])->assertStatus(422);
});

test('review is forbidden until answers are released, then shows the key', function () {
    ['test' => $test, 'student' => $student, 'q1' => $q1] = mcqScenario();
    Sanctum::actingAs($student);

    // Attempt while open.
    $this->postJson("/api/v1/mcq-tests/{$test->id}/submit", [
        'answers' => [['question_id' => $q1->id, 'option_id' => correctOptionId($q1)]],
    ])->assertCreated();

    // Before release → 403.
    $this->getJson("/api/v1/mcq-tests/{$test->id}/review")->assertForbidden();

    // Close window + release answers.
    $test->update(['available_from' => now()->subDays(2), 'available_to' => now()->subDay(), 'answers_released_at' => now()]);

    $this->getJson("/api/v1/mcq-tests/{$test->id}/review")
        ->assertOk()
        ->assertJsonPath('data.score', 1)
        ->assertJsonStructure(['data' => ['questions' => [['correct_option_id', 'your_option_id']]]]);
});
