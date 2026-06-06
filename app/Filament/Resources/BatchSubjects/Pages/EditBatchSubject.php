<?php

namespace App\Filament\Resources\BatchSubjects\Pages;

use App\Filament\Resources\BatchSubjects\BatchSubjectResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditBatchSubject extends EditRecord
{
    protected static string $resource = BatchSubjectResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
