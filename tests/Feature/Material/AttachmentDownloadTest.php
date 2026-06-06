<?php

use App\Enums\EnrollmentStatus;
use App\Models\Attachment;
use App\Models\BatchSubject;
use App\Models\Enrollment;
use App\Models\User;
use App\Services\Material\MaterialService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake(MaterialService::DISK);
});

/** Create an attachment on an offering with a real file on the fake disk. */
function offeringAttachment(): Attachment
{
    $offering = BatchSubject::factory()->create();
    $path = 'attachments/'.Str::random(40).'.pdf';
    Storage::disk(MaterialService::DISK)->put($path, 'PDF BYTES');

    return Attachment::factory()->create([
        'attachable_type' => BatchSubject::class,
        'attachable_id' => $offering->id,
        'path' => $path,
        'original_name' => 'notes.pdf',
    ]);
}

test('downloading an attachment requires authentication', function () {
    $attachment = offeringAttachment();

    $this->getJson("/api/v1/attachments/{$attachment->id}/download")
        ->assertUnauthorized();
});

test('an enrolled student can download a material for their batch', function () {
    $attachment = offeringAttachment();
    $student = User::factory()->student()->create();
    Enrollment::factory()->create([
        'batch_id' => $attachment->attachable->batch_id,
        'user_id' => $student->id,
        'status' => EnrollmentStatus::Active,
    ]);

    Sanctum::actingAs($student);

    $this->get("/api/v1/attachments/{$attachment->id}/download")
        ->assertOk()
        ->assertDownload('notes.pdf');
});

test('a student not enrolled in the batch is forbidden', function () {
    $attachment = offeringAttachment();

    Sanctum::actingAs(User::factory()->student()->create());

    $this->get("/api/v1/attachments/{$attachment->id}/download")
        ->assertForbidden();
});
