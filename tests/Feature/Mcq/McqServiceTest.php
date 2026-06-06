<?php

use App\Models\BatchSubject;
use App\Models\McqTest;
use App\Models\User;
use App\Services\Mcq\McqService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->service = app(McqService::class);
});

function testPayload(BatchSubject $offering, array $questions): array
{
    return [
        'batch_subject_id' => $offering->id,
        'title' => 'Unit Quiz',
        'available_from' => now()->subHour(),
        'available_to' => now()->addHour(),
        'questions' => $questions,
    ];
}

function questionWith(int $optionCount, int $correctCount, int $marks = 1): array
{
    $options = [];
    for ($i = 0; $i < $optionCount; $i++) {
        $options[] = ['option_text' => "Opt {$i}", 'is_correct' => $i < $correctCount];
    }

    return ['question_text' => 'Q?', 'marks' => $marks, 'options' => $options];
}

test('create builds the test, questions and options and computes total marks', function () {
    $offering = BatchSubject::factory()->create();
    $teacher = User::factory()->teacher()->create();

    $test = $this->service->create(testPayload($offering, [
        questionWith(4, 1, marks: 2),
        questionWith(3, 1, marks: 3),
    ]), $teacher);

    expect($test->total_marks)->toBe(5)
        ->and($test->created_by)->toBe($teacher->id)
        ->and($test->is_published)->toBeFalse()
        ->and($test->questions()->count())->toBe(2)
        ->and($test->questions()->first()->options()->count())->toBe(4);
});

test('a question must have exactly one correct option', function () {
    $offering = BatchSubject::factory()->create();
    $teacher = User::factory()->teacher()->create();

    // zero correct
    expect(fn () => $this->service->create(testPayload($offering, [questionWith(4, 0)]), $teacher))
        ->toThrow(ValidationException::class);

    // two correct
    expect(fn () => $this->service->create(testPayload($offering, [questionWith(4, 2)]), $teacher))
        ->toThrow(ValidationException::class);

    expect(McqTest::count())->toBe(0);
});

test('a question must have at least two options, and a test at least one question', function () {
    $offering = BatchSubject::factory()->create();
    $teacher = User::factory()->teacher()->create();

    expect(fn () => $this->service->create(testPayload($offering, [questionWith(1, 1)]), $teacher))
        ->toThrow(ValidationException::class);

    expect(fn () => $this->service->create(testPayload($offering, []), $teacher))
        ->toThrow(ValidationException::class);
});

test('publish and releaseAnswers flip the right flags', function () {
    $test = McqTest::factory()->unpublished()->create();

    $this->service->publish($test);
    expect($test->fresh()->is_published)->toBeTrue();

    $this->service->releaseAnswers($test);
    expect($test->fresh()->answers_released_at)->not->toBeNull();
});
