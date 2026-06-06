<?php

namespace App\Filament\Resources\McqTests\Pages;

use App\Filament\Resources\McqTests\McqTestResource;
use App\Services\Mcq\McqService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateMcqTest extends CreateRecord
{
    protected static string $resource = McqTestResource::class;

    /**
     * Build the whole test (questions + options) via the service, which
     * validates "exactly one correct option per question" and computes marks.
     */
    protected function handleRecordCreation(array $data): Model
    {
        return app(McqService::class)->create($data, auth()->user());
    }
}
