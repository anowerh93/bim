<?php

namespace App\Filament\Resources\McqTests\Pages;

use App\Filament\Resources\McqTests\McqTestResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMcqTests extends ListRecords
{
    protected static string $resource = McqTestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
