<?php

use App\Models\Batch;
use App\Models\BatchSubject;
use App\Models\Campus;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the hierarchy relationships resolve campus -> course -> subject -> batch', function () {
    $batch = Batch::factory()->create();
    $subject = Subject::factory()->create(['course_id' => $batch->course_id]);
    $teacher = User::factory()->teacher()->create();

    $offering = BatchSubject::factory()->create([
        'batch_id' => $batch->id,
        'subject_id' => $subject->id,
        'teacher_id' => $teacher->id,
    ]);

    expect($batch->course)->toBeInstanceOf(Course::class)
        ->and($batch->campus)->toBeInstanceOf(Campus::class)
        ->and($offering->teacher->is($teacher))->toBeTrue()
        ->and($offering->subject->is($subject))->toBeTrue()
        ->and($subject->course->is($batch->course))->toBeTrue();
});

test('a subject can only be offered once per batch', function () {
    $batch = Batch::factory()->create();
    $subject = Subject::factory()->create(['course_id' => $batch->course_id]);

    BatchSubject::factory()->create(['batch_id' => $batch->id, 'subject_id' => $subject->id]);

    expect(fn () => BatchSubject::factory()->create(['batch_id' => $batch->id, 'subject_id' => $subject->id]))
        ->toThrow(QueryException::class);
});

test('a student cannot have two enrollment rows in the same batch', function () {
    $batch = Batch::factory()->create();
    $student = User::factory()->student()->create();

    Enrollment::factory()->create(['batch_id' => $batch->id, 'user_id' => $student->id]);

    expect(fn () => Enrollment::factory()->create(['batch_id' => $batch->id, 'user_id' => $student->id]))
        ->toThrow(QueryException::class);
});
