<?php

namespace App\Filament\Resources\McqTests\Pages;

use App\Filament\Resources\McqTests\McqTestResource;
use App\Models\McqTest;
use App\Services\Mcq\McqService;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditMcqTest extends EditRecord
{
    protected static string $resource = McqTestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    /**
     * Hydrate the questions/options repeater from the stored relations.
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var McqTest $record */
        $record = $this->getRecord();

        $data['questions'] = $record->questions()->with('options')->get()->map(fn ($question) => [
            'question_text' => $question->question_text,
            'marks' => $question->marks,
            'options' => $question->options->map(fn ($option) => [
                'option_text' => $option->option_text,
                'is_correct' => $option->is_correct,
            ])->all(),
        ])->all();

        return $data;
    }

    /**
     * @param  McqTest  $record
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return app(McqService::class)->update($record, $data);
    }
}
