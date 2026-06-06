<?php

namespace App\Filament\Resources\Enrollments\Pages;

use App\Enums\EnrollmentStatus;
use App\Filament\Resources\Enrollments\EnrollmentResource;
use App\Models\Batch;
use App\Models\User;
use App\Services\Enrollment\EnrollmentService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateEnrollment extends CreateRecord
{
    protected static string $resource = EnrollmentResource::class;

    /**
     * Delegate creation to the domain service so the duplicate guard and
     * soft-delete restore behave identically to the (future) API.
     */
    protected function handleRecordCreation(array $data): Model
    {
        return app(EnrollmentService::class)->enroll(
            batch: Batch::findOrFail($data['batch_id']),
            student: User::findOrFail($data['user_id']),
            rollNo: $data['roll_no'] ?? null,
            status: EnrollmentStatus::from($data['status']),
        );
    }
}
