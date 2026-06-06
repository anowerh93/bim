<?php

namespace App\Filament\Resources\ClassSessions\Pages;

use App\Filament\Resources\ClassSessions\ClassSessionResource;
use App\Models\ClassSession;
use App\Services\Schedule\ScheduleService;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditClassSession extends EditRecord
{
    protected static string $resource = ClassSessionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    /**
     * @param  ClassSession  $record
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return app(ScheduleService::class)->update(
            session: $record,
            actor: auth()->user(),
            data: $data,
        );
    }
}
