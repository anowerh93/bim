<?php

namespace App\Filament\Resources\BatchSubjects\Pages;

use App\Filament\Resources\BatchSubjects\BatchSubjectResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListBatchSubjects extends ListRecords
{
    protected static string $resource = BatchSubjectResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
