<?php

use App\Enums\EnrollmentStatus;
use App\Models\Attachment;
use App\Models\BatchSubject;
use App\Models\Enrollment;
use App\Models\Syllabus;
use App\Models\SyllabusItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

/**
 * @return array{student: User, offering: BatchSubject}
 */
function offeringScenario(): array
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

test('the offerings list is student-only and authenticated', function () {
    $this->getJson('/api/v1/offerings')->assertUnauthorized();

    Sanctum::actingAs(User::factory()->teacher()->create());
    $this->getJson('/api/v1/offerings')->assertForbidden();
});

test('a student sees only their own classes', function () {
    ['student' => $student, 'offering' => $offering] = offeringScenario();
    $otherOffering = BatchSubject::factory()->create();

    Sanctum::actingAs($student);

    $ids = collect($this->getJson('/api/v1/offerings')->assertOk()->json('data'))->pluck('id');

    expect($ids)->toContain($offering->id)->not->toContain($otherOffering->id);
});

test('a student can read the syllabus of their class', function () {
    ['student' => $student, 'offering' => $offering] = offeringScenario();
    $syllabus = Syllabus::factory()->create(['batch_subject_id' => $offering->id]);
    SyllabusItem::factory()->count(2)->create(['syllabus_id' => $syllabus->id]);

    Sanctum::actingAs($student);

    $this->getJson("/api/v1/offerings/{$offering->id}/syllabus")
        ->assertOk()
        ->assertJsonPath('data.id', $syllabus->id)
        ->assertJsonCount(2, 'data.items');
});

test('a class without a syllabus returns null data', function () {
    ['student' => $student, 'offering' => $offering] = offeringScenario();

    Sanctum::actingAs($student);

    $this->getJson("/api/v1/offerings/{$offering->id}/syllabus")
        ->assertOk()
        ->assertExactJson(['data' => null]);
});

test('a student cannot read the syllabus of a class they are not in', function () {
    ['student' => $student] = offeringScenario();
    $other = BatchSubject::factory()->create();
    Syllabus::factory()->create(['batch_subject_id' => $other->id]);

    Sanctum::actingAs($student);

    $this->getJson("/api/v1/offerings/{$other->id}/syllabus")->assertForbidden();
});

test('a student sees their class materials with a download url', function () {
    ['student' => $student, 'offering' => $offering] = offeringScenario();
    $attachment = Attachment::factory()->create([
        'attachable_type' => BatchSubject::class,
        'attachable_id' => $offering->id,
        'original_name' => 'notes.pdf',
    ]);

    Sanctum::actingAs($student);

    $this->getJson("/api/v1/offerings/{$offering->id}/materials")
        ->assertOk()
        ->assertJsonPath('data.0.id', $attachment->id)
        ->assertJsonPath('data.0.name', 'notes.pdf')
        ->assertJsonPath('data.0.download_url', route('attachments.download', $attachment));
});

test('a student cannot list materials for another class', function () {
    ['student' => $student] = offeringScenario();
    $other = BatchSubject::factory()->create();

    Sanctum::actingAs($student);

    $this->getJson("/api/v1/offerings/{$other->id}/materials")->assertForbidden();
});
