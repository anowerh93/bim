<?php

namespace App\Services\Material;

use App\Contracts\HasOwningOffering;
use App\Enums\EnrollmentStatus;
use App\Models\Attachment;
use App\Models\BatchSubject;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Owns creation/deletion of file attachments and decides who may read them.
 * Files live on a PRIVATE disk under randomized names; the original filename is
 * stored separately and never used as a path. Uploads are validated (type/size)
 * as defence in depth on top of the Form Request / Filament layer.
 */
class MaterialService
{
    public const DISK = 'local'; // storage/app/private — not web-accessible

    public const DIRECTORY = 'attachments';

    public const MAX_BYTES = 20 * 1024 * 1024; // 20 MB

    /** @var list<string> */
    public const ALLOWED_MIME = [
        'application/pdf',
        'image/jpeg',
        'image/png',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/vnd.ms-powerpoint',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation',
    ];

    /**
     * Attach a file to an attachable model, enforcing that the actor manages it.
     *
     * @throws AuthorizationException|ValidationException
     */
    public function attach(UploadedFile $file, Model $attachable, User $actor): Attachment
    {
        $this->assertCanManage($attachable, $actor);
        $this->validateFile($file);

        // store() generates a random, non-guessable filename on the private disk.
        $path = $file->store(self::DIRECTORY, self::DISK);

        return $attachable->attachments()->create([
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime' => $file->getMimeType() ?: $file->getClientMimeType(),
            'size' => $file->getSize(),
            'uploaded_by' => $actor->id,
        ]);
    }

    /**
     * @throws AuthorizationException
     */
    public function delete(Attachment $attachment, User $actor): void
    {
        $this->assertCanManage($attachment->attachable, $actor);

        Storage::disk(self::DISK)->delete($attachment->path);
        $attachment->delete();
    }

    /**
     * Whether a user may read/download an attachment: admins always; the
     * offering's teacher; or a student with an active enrollment in its batch.
     */
    public function canView(User $user, Attachment $attachment): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        $offering = $this->offeringFor($attachment->attachable);

        if ($offering === null) {
            return false;
        }

        if ($user->isTeacher()) {
            return $offering->teacher_id === $user->id;
        }

        if ($user->isStudent()) {
            return $offering->batch
                ->enrollments()
                ->where('user_id', $user->id)
                ->where('status', EnrollmentStatus::Active->value)
                ->exists();
        }

        return false;
    }

    /**
     * @throws AuthorizationException
     */
    public function assertCanManage(?Model $attachable, User $actor): void
    {
        if ($actor->isAdmin()) {
            return;
        }

        $offering = $this->offeringFor($attachable);

        if ($actor->isTeacher() && $offering && $offering->teacher_id === $actor->id) {
            return;
        }

        throw new AuthorizationException('You do not manage this material.');
    }

    private function offeringFor(?Model $attachable): ?BatchSubject
    {
        return $attachable instanceof HasOwningOffering
            ? $attachable->owningOffering()
            : null;
    }

    /**
     * @throws ValidationException
     */
    private function validateFile(UploadedFile $file): void
    {
        $mime = $file->getMimeType() ?: $file->getClientMimeType();

        if (! in_array($mime, self::ALLOWED_MIME, true)) {
            throw ValidationException::withMessages(['file' => ['Unsupported file type.']]);
        }

        if ($file->getSize() > self::MAX_BYTES) {
            throw ValidationException::withMessages(['file' => ['File exceeds the 20 MB limit.']]);
        }
    }
}
