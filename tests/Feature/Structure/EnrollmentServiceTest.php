<?php

use App\Enums\EnrollmentStatus;
use App\Models\Batch;
use App\Models\Enrollment;
use App\Models\User;
use App\Services\Enrollment\EnrollmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->service = app(EnrollmentService::class);
});

test('it enrolls a student into a batch with an active status and roll number', function () {
    $batch = Batch::factory()->create();
    $student = User::factory()->student()->create();

    $enrollment = $this->service->enroll($batch, $student, rollNo: '07');

    expect($enrollment->batch_id)->toBe($batch->id)
        ->and($enrollment->user_id)->toBe($student->id)
        ->and($enrollment->roll_no)->toBe('07')
        ->and($enrollment->status)->toBe(EnrollmentStatus::Active);
});

test('it refuses to enroll a non-student account', function () {
    $batch = Batch::factory()->create();
    $teacher = User::factory()->teacher()->create();

    expect(fn () => $this->service->enroll($batch, $teacher))
        ->toThrow(ValidationException::class);

    expect(Enrollment::count())->toBe(0);
});

test('it prevents enrolling the same student twice in a batch', function () {
    $batch = Batch::factory()->create();
    $student = User::factory()->student()->create();

    $this->service->enroll($batch, $student);

    expect(fn () => $this->service->enroll($batch, $student))
        ->toThrow(ValidationException::class);

    expect(Enrollment::where('batch_id', $batch->id)->where('user_id', $student->id)->count())->toBe(1);
});

test('re-enrolling a previously dropped (soft-deleted) student restores the record', function () {
    $batch = Batch::factory()->create();
    $student = User::factory()->student()->create();

    $first = $this->service->enroll($batch, $student, rollNo: '07');
    $first->delete();

    $second = $this->service->enroll($batch, $student, rollNo: '09');

    expect($second->id)->toBe($first->id)            // same row restored, not a new one
        ->and($second->trashed())->toBeFalse()
        ->and($second->roll_no)->toBe('09');
});
