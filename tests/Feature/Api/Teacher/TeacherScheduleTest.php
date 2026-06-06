<?php

use App\Enums\ClassSessionStatus;
use App\Models\BatchSubject;
use App\Models\ClassSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

$payload = [
    'topic' => 'Recruitment',
    'scheduled_date' => '2026-03-01',
    'start_time' => '18:00',
    'end_time' => '19:30',
    'room' => '301',
];

test('a teacher schedules a session on their own offering', function () use ($payload) {
    $teacher = User::factory()->teacher()->create();
    $offering = BatchSubject::factory()->create(['teacher_id' => $teacher->id]);

    Sanctum::actingAs($teacher);

    $this->postJson("/api/v1/teacher/offerings/{$offering->id}/sessions", $payload)
        ->assertCreated()
        ->assertJsonPath('data.topic', 'Recruitment');

    expect(ClassSession::where('batch_subject_id', $offering->id)->count())->toBe(1);
});

test('a teacher cannot schedule on another teachers offering', function () use ($payload) {
    $teacher = User::factory()->teacher()->create();
    $foreign = BatchSubject::factory()->create();

    Sanctum::actingAs($teacher);

    $this->postJson("/api/v1/teacher/offerings/{$foreign->id}/sessions", $payload)->assertForbidden();
    expect(ClassSession::count())->toBe(0);
});

test('a teacher updates and deletes their own session', function () {
    $teacher = User::factory()->teacher()->create();
    $offering = BatchSubject::factory()->create(['teacher_id' => $teacher->id]);
    $session = ClassSession::factory()->create(['batch_subject_id' => $offering->id]);

    Sanctum::actingAs($teacher);

    $this->putJson("/api/v1/teacher/sessions/{$session->id}", [
        'topic' => 'Updated',
        'scheduled_date' => '2026-03-02',
        'start_time' => '17:00',
        'status' => ClassSessionStatus::Held->value,
    ])->assertOk()->assertJsonPath('data.topic', 'Updated');

    expect($session->fresh()->status)->toBe(ClassSessionStatus::Held);

    $this->deleteJson("/api/v1/teacher/sessions/{$session->id}")->assertOk();
    expect(ClassSession::find($session->id))->toBeNull();
});

test('a teacher cannot touch a session on another teachers offering', function () {
    $teacher = User::factory()->teacher()->create();
    $foreign = ClassSession::factory()->create(['batch_subject_id' => BatchSubject::factory()->create()->id]);

    Sanctum::actingAs($teacher);

    $this->putJson("/api/v1/teacher/sessions/{$foreign->id}", [
        'scheduled_date' => '2026-03-02',
        'start_time' => '17:00',
    ])->assertForbidden();

    $this->deleteJson("/api/v1/teacher/sessions/{$foreign->id}")->assertForbidden();
});
