<?php

use App\Enums\EnrollmentStatus;
use App\Enums\NoticeScope;
use App\Jobs\SendNoticePush;
use App\Models\BatchSubject;
use App\Models\Enrollment;
use App\Models\Notice;
use App\Models\User;
use App\Services\Notice\RecipientResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('students cannot reach the teacher authoring API', function () {
    Sanctum::actingAs(User::factory()->student()->create());

    $this->getJson('/api/v1/teacher/offerings')->assertForbidden();
});

test('a teacher sees only the offerings they teach', function () {
    $teacher = User::factory()->teacher()->create();
    $mine = BatchSubject::factory()->create(['teacher_id' => $teacher->id]);
    $other = BatchSubject::factory()->create();

    Sanctum::actingAs($teacher);

    $ids = collect($this->getJson('/api/v1/teacher/offerings')->assertOk()->json('data'))->pluck('id');

    expect($ids)->toContain($mine->id)->not->toContain($other->id);
});

test('a teacher posts a class notice which publishes and queues push', function () {
    Queue::fake();

    $teacher = User::factory()->teacher()->create();
    $offering = BatchSubject::factory()->create(['teacher_id' => $teacher->id]);

    Sanctum::actingAs($teacher);

    $this->postJson('/api/v1/teacher/notices', [
        'batch_subject_id' => $offering->id,
        'title' => 'Quiz tomorrow',
        'body' => 'Be ready.',
    ])->assertCreated()->assertJsonPath('data.scope', NoticeScope::BatchSubject->value);

    $notice = Notice::sole();
    expect($notice->author_id)->toBe($teacher->id)
        ->and($notice->scope_id)->toBe($offering->id)
        ->and($notice->isPublished())->toBeTrue();

    Queue::assertPushed(SendNoticePush::class);
});

test('a teacher cannot post a notice to another teachers class', function () {
    $teacher = User::factory()->teacher()->create();
    $foreign = BatchSubject::factory()->create(); // someone else's

    Sanctum::actingAs($teacher);

    $this->postJson('/api/v1/teacher/notices', [
        'batch_subject_id' => $foreign->id,
        'title' => 'X',
        'body' => 'Y',
    ])->assertForbidden();

    expect(Notice::count())->toBe(0);
});

test('the targeted class is what receives the notice', function () {
    Queue::fake();
    $teacher = User::factory()->teacher()->create();
    $offering = BatchSubject::factory()->create(['teacher_id' => $teacher->id]);
    $student = User::factory()->student()->create();
    Enrollment::factory()->create([
        'batch_id' => $offering->batch_id,
        'user_id' => $student->id,
        'status' => EnrollmentStatus::Active,
    ]);

    Sanctum::actingAs($teacher);
    $this->postJson('/api/v1/teacher/notices', [
        'batch_subject_id' => $offering->id,
        'title' => 'Hello class',
        'body' => 'Notice body',
    ])->assertCreated();

    // The recipient resolver should resolve exactly this student.
    $notice = Notice::sole();
    $recipients = app(RecipientResolver::class)->resolve($notice)->pluck('id');
    expect($recipients)->toEqual(collect([$student->id]));
});
