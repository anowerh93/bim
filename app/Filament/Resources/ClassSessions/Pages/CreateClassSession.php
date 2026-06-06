<?php

namespace App\Filament\Resources\ClassSessions\Pages;

use App\Filament\Resources\ClassSessions\ClassSessionResource;
use App\Models\BatchSubject;
use App\Services\Schedule\ScheduleService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateClassSession extends CreateRecord
{
    protected static string $resource = ClassSessionResource::class;

    /**
     * Schedule via the domain service so the offering-ownership guard is the
     * same one the API will use.
     */
    protected function handleRecordCreation(array $data): Model
    {
        $offering = BatchSubject::findOrFail($data['batch_subject_id']);

        return app(ScheduleService::class)->schedule(
            offering: $offering,
            actor: auth()->user(),
            data: $data,
        );
    }
}
