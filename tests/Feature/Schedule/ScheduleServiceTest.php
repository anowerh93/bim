<?php

use App\Enums\ClassSessionStatus;
use App\Models\BatchSubject;
use App\Models\ClassSession;
use App\Models\User;
use App\Services\Schedule\ScheduleService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->service = app(ScheduleService::class);
});

$payload = [
    'topic' => 'Recruitment',
    'scheduled_date' => '2026-03-01',
    'start_time' => '18:00',
    'end_time' => '19:30',
    'room' => 'Room 301',
    'status' => ClassSessionStatus::Scheduled,
];

test('the assigned teacher can schedule a class for their own offering', function () use ($payload) {
    $teacher = User::factory()->teacher()->create();
    $offering = BatchSubject::factory()->create(['teacher_id' => $teacher->id]);

    $session = $this->service->schedule($offering, $teacher, $payload);

    expect($session->batch_subject_id)->toBe($offering->id)
        ->and($session->topic)->toBe('Recruitment')
        ->and(ClassSession::count())->toBe(1);
});

test('a teacher cannot schedule a class for an offering they do not teach', function () use ($payload) {
    $offering = BatchSubject::factory()->create(['teacher_id' => User::factory()->teacher()->create()->id]);
    $otherTeacher = User::factory()->teacher()->create();

    expect(fn () => $this->service->schedule($offering, $otherTeacher, $payload))
        ->toThrow(AuthorizationException::class);

    expect(ClassSession::count())->toBe(0);
});

test('an admin can schedule a class for any offering', function () use ($payload) {
    $admin = User::factory()->admin()->create();
    $offering = BatchSubject::factory()->create(['teacher_id' => User::factory()->teacher()->create()->id]);

    $session = $this->service->schedule($offering, $admin, $payload);

    expect($session->exists)->toBeTrue();
});

test('a teacher cannot update a class session on another teachers offering', function () {
    $offering = BatchSubject::factory()->create(['teacher_id' => User::factory()->teacher()->create()->id]);
    $session = ClassSession::factory()->create(['batch_subject_id' => $offering->id]);
    $otherTeacher = User::factory()->teacher()->create();

    expect(fn () => $this->service->update($session, $otherTeacher, ['room' => 'Hacked']))
        ->toThrow(AuthorizationException::class);

    expect($session->fresh()->room)->not->toBe('Hacked');
});

test('the assigned teacher can update their own class session', function () {
    $teacher = User::factory()->teacher()->create();
    $offering = BatchSubject::factory()->create(['teacher_id' => $teacher->id]);
    $session = ClassSession::factory()->create(['batch_subject_id' => $offering->id]);

    $this->service->update($session, $teacher, ['status' => ClassSessionStatus::Held]);

    expect($session->fresh()->status)->toBe(ClassSessionStatus::Held);
});

test('deleting an offering cascades to its class sessions', function () {
    $offering = BatchSubject::factory()->create();
    ClassSession::factory()->count(3)->create(['batch_subject_id' => $offering->id]);

    $offering->delete();

    expect(ClassSession::where('batch_subject_id', $offering->id)->count())->toBe(0);
});
