<?php

use App\Enums\EnrollmentStatus;
use App\Models\Attachment;
use App\Models\BatchSubject;
use App\Models\Enrollment;
use App\Models\User;
use App\Services\Material\MaterialService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake(MaterialService::DISK);
    $this->service = app(MaterialService::class);
});

test('the offering teacher can attach a file, stored privately with a randomized name', function () {
    $teacher = User::factory()->teacher()->create();
    $offering = BatchSubject::factory()->create(['teacher_id' => $teacher->id]);
    $file = UploadedFile::fake()->create('lecture notes.pdf', 100, 'application/pdf');

    $attachment = $this->service->attach($file, $offering, $teacher);

    expect($attachment->original_name)->toBe('lecture notes.pdf')
        ->and($attachment->mime)->toBe('application/pdf')
        ->and($attachment->path)->toStartWith('attachments/')
        ->and($attachment->path)->not->toContain('lecture notes') // name not derived from original
        ->and($attachment->uploaded_by)->toBe($teacher->id);

    Storage::disk(MaterialService::DISK)->assertExists($attachment->path);
});

test('a teacher cannot attach to another teachers offering', function () {
    $offering = BatchSubject::factory()->create(['teacher_id' => User::factory()->teacher()->create()->id]);
    $intruder = User::factory()->teacher()->create();
    $file = UploadedFile::fake()->create('x.pdf', 10, 'application/pdf');

    expect(fn () => $this->service->attach($file, $offering, $intruder))
        ->toThrow(AuthorizationException::class);

    expect(Attachment::count())->toBe(0);
    Storage::disk(MaterialService::DISK)->assertDirectoryEmpty('attachments');
});

test('an admin can attach to any offering', function () {
    $admin = User::factory()->admin()->create();
    $offering = BatchSubject::factory()->create();

    $attachment = $this->service->attach(
        UploadedFile::fake()->image('slide.png'),
        $offering,
        $admin,
    );

    expect($attachment->exists)->toBeTrue();
});

test('disallowed file types and oversized files are rejected', function () {
    $admin = User::factory()->admin()->create();
    $offering = BatchSubject::factory()->create();

    expect(fn () => $this->service->attach(
        UploadedFile::fake()->create('hack.exe', 10, 'application/x-msdownload'),
        $offering,
        $admin,
    ))->toThrow(ValidationException::class);

    expect(fn () => $this->service->attach(
        UploadedFile::fake()->create('huge.pdf', 30 * 1024, 'application/pdf'),
        $offering,
        $admin,
    ))->toThrow(ValidationException::class);

    expect(Attachment::count())->toBe(0);
});

test('deleting an attachment removes both the record and the stored file', function () {
    $admin = User::factory()->admin()->create();
    $offering = BatchSubject::factory()->create();
    $attachment = $this->service->attach(UploadedFile::fake()->create('a.pdf', 10, 'application/pdf'), $offering, $admin);
    $path = $attachment->path;

    $this->service->delete($attachment, $admin);

    expect(Attachment::find($attachment->id))->toBeNull();
    Storage::disk(MaterialService::DISK)->assertMissing($path);
});

test('canView allows admin, the owning teacher and active enrolled students only', function () {
    $teacher = User::factory()->teacher()->create();
    $offering = BatchSubject::factory()->create(['teacher_id' => $teacher->id]);
    $attachment = Attachment::factory()->create([
        'attachable_type' => BatchSubject::class,
        'attachable_id' => $offering->id,
    ]);

    $student = User::factory()->student()->create();
    Enrollment::factory()->create([
        'batch_id' => $offering->batch_id,
        'user_id' => $student->id,
        'status' => EnrollmentStatus::Active,
    ]);

    $otherStudent = User::factory()->student()->create();
    $otherTeacher = User::factory()->teacher()->create();

    expect($this->service->canView(User::factory()->admin()->create(), $attachment))->toBeTrue()
        ->and($this->service->canView($teacher, $attachment))->toBeTrue()
        ->and($this->service->canView($student, $attachment))->toBeTrue()
        ->and($this->service->canView($otherStudent, $attachment))->toBeFalse()
        ->and($this->service->canView($otherTeacher, $attachment))->toBeFalse();
});
