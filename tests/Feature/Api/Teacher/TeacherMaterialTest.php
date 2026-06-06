<?php

use App\Models\Attachment;
use App\Models\BatchSubject;
use App\Models\User;
use App\Services\Material\MaterialService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(fn () => Storage::fake(MaterialService::DISK));

test('a teacher uploads a material to their own offering', function () {
    $teacher = User::factory()->teacher()->create();
    $offering = BatchSubject::factory()->create(['teacher_id' => $teacher->id]);

    Sanctum::actingAs($teacher);

    $response = $this->postJson("/api/v1/teacher/offerings/{$offering->id}/materials", [
        'file' => UploadedFile::fake()->create('notes.pdf', 100, 'application/pdf'),
    ])->assertCreated()->assertJsonPath('data.name', 'notes.pdf');

    $attachment = Attachment::sole();
    expect($attachment->attachable_id)->toBe($offering->id)
        ->and($attachment->uploaded_by)->toBe($teacher->id);
    Storage::disk(MaterialService::DISK)->assertExists($attachment->path);
});

test('a teacher cannot upload to another teachers offering', function () {
    $teacher = User::factory()->teacher()->create();
    $foreign = BatchSubject::factory()->create();

    Sanctum::actingAs($teacher);

    $this->postJson("/api/v1/teacher/offerings/{$foreign->id}/materials", [
        'file' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf'),
    ])->assertForbidden();

    expect(Attachment::count())->toBe(0);
});

test('a teacher deletes a material from their own offering, removing the file', function () {
    $teacher = User::factory()->teacher()->create();
    $offering = BatchSubject::factory()->create(['teacher_id' => $teacher->id]);
    $attachment = app(MaterialService::class)->attach(
        UploadedFile::fake()->create('a.pdf', 10, 'application/pdf'),
        $offering,
        $teacher,
    );

    Sanctum::actingAs($teacher);

    $this->deleteJson("/api/v1/teacher/materials/{$attachment->id}")->assertOk();

    expect(Attachment::find($attachment->id))->toBeNull();
    Storage::disk(MaterialService::DISK)->assertMissing($attachment->path);
});

test('a teacher cannot delete another teachers material', function () {
    $teacher = User::factory()->teacher()->create();
    $foreign = BatchSubject::factory()->create();
    $attachment = Attachment::factory()->create([
        'attachable_type' => BatchSubject::class,
        'attachable_id' => $foreign->id,
    ]);

    Sanctum::actingAs($teacher);

    $this->deleteJson("/api/v1/teacher/materials/{$attachment->id}")->assertForbidden();
    expect(Attachment::find($attachment->id))->not->toBeNull();
});
