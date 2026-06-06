<?php

use App\Enums\EnrollmentStatus;
use App\Models\BatchSubject;
use App\Models\Enrollment;
use App\Models\McqAttempt;
use App\Models\McqQuestion;
use App\Models\McqTest;
use App\Models\User;
use App\Services\Mcq\GradingService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->grading = app(GradingService::class);
});

/**
 * Build a published, currently-open test with 2 single-mark questions (first
 * option correct) and an active-enrolled student. Apply $state to the test.
 *
 * @return array{test: McqTest, student: User, q1: McqQuestion, q2: McqQuestion}
 */
function mcqScenario(array $state = []): array
{
    $offering = BatchSubject::factory()->create();
    $test = McqTest::factory()->availableNow()->create(array_merge([
        'batch_subject_id' => $offering->id,
        'total_marks' => 2,
    ], $state));

    $q1 = McqQuestion::factory()->for($test, 'test')->withOptions(4)->create(['marks' => 1, 'order' => 1]);
    $q2 = McqQuestion::factory()->for($test, 'test')->withOptions(4)->create(['marks' => 1, 'order' => 2]);

    $student = User::factory()->student()->create();
    Enrollment::factory()->create([
        'batch_id' => $offering->batch_id,
        'user_id' => $student->id,
        'status' => EnrollmentStatus::Active,
    ]);

    return compact('test', 'student', 'q1', 'q2');
}

function correctOptionId(McqQuestion $q): int
{
    return $q->options()->where('is_correct', true)->value('id');
}

function wrongOptionId(McqQuestion $q): int
{
    return $q->options()->where('is_correct', false)->value('id');
}

test('the student payload never exposes which option is correct', function () {
    ['test' => $test] = mcqScenario();

    $payload = $this->grading->studentPayload($test);

    $optionsJson = json_encode($payload);
    expect($optionsJson)->not->toContain('is_correct');

    foreach ($payload['questions'] as $question) {
        foreach ($question['options'] as $option) {
            expect($option)->not->toHaveKey('is_correct');
        }
    }
});

test('the score is computed on the server from the answer key', function () {
    ['test' => $test, 'student' => $student, 'q1' => $q1, 'q2' => $q2] = mcqScenario();

    $attempt = $this->grading->submit($test, $student, [
        $q1->id => correctOptionId($q1),
        $q2->id => wrongOptionId($q2),
    ]);

    expect($attempt->score)->toBe(1)
        ->and($attempt->answers()->count())->toBe(2)
        ->and($attempt->submitted_at)->not->toBeNull();
});

test('submitting outside the availability window is rejected', function () {
    ['test' => $test, 'student' => $student, 'q1' => $q1] = mcqScenario(); // open
    $test->update(['available_from' => now()->subDays(2), 'available_to' => now()->subDay()]); // now closed

    expect(fn () => $this->grading->submit($test, $student, [$q1->id => correctOptionId($q1)]))
        ->toThrow(ValidationException::class);

    expect(McqAttempt::count())->toBe(0);
});

test('an unpublished test cannot be submitted', function () {
    ['test' => $test, 'student' => $student, 'q1' => $q1] = mcqScenario(['is_published' => false]);

    expect(fn () => $this->grading->submit($test, $student, [$q1->id => correctOptionId($q1)]))
        ->toThrow(ValidationException::class);
});

test('a student can only submit once', function () {
    ['test' => $test, 'student' => $student, 'q1' => $q1] = mcqScenario();

    $this->grading->submit($test, $student, [$q1->id => correctOptionId($q1)]);

    expect(fn () => $this->grading->submit($test, $student, [$q1->id => correctOptionId($q1)]))
        ->toThrow(ValidationException::class);

    expect(McqAttempt::where('mcq_test_id', $test->id)->where('user_id', $student->id)->count())->toBe(1);
});

test('a student not enrolled in the class cannot attempt', function () {
    ['test' => $test, 'q1' => $q1] = mcqScenario();
    $outsider = User::factory()->student()->create();

    expect(fn () => $this->grading->submit($test, $outsider, [$q1->id => correctOptionId($q1)]))
        ->toThrow(AuthorizationException::class);
});

test('choosing an option from another question is ignored, not counted', function () {
    ['test' => $test, 'student' => $student, 'q1' => $q1, 'q2' => $q2] = mcqScenario();

    // Map q1 to q2's correct option id — must not score.
    $attempt = $this->grading->submit($test, $student, [
        $q1->id => correctOptionId($q2),
    ]);

    expect($attempt->score)->toBe(0)
        ->and($attempt->answers()->count())->toBe(0);
});
