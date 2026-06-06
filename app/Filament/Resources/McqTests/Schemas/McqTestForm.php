<?php

namespace App\Filament\Resources\McqTests\Schemas;

use App\Models\BatchSubject;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class McqTestForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('batch_subject_id')
                    ->label('Class (offering)')
                    ->relationship('batchSubject', 'id')
                    ->getOptionLabelFromRecordUsing(
                        fn (BatchSubject $record) => "{$record->batch?->name} — {$record->subject?->title}",
                    )
                    ->searchable()
                    ->preload()
                    ->required(),
                TextInput::make('title')->required()->maxLength(255),
                Textarea::make('instructions')->rows(2)->columnSpanFull(),
                TextInput::make('duration_minutes')
                    ->numeric()
                    ->minValue(0)
                    ->helperText('Leave blank or 0 for untimed.'),
                DateTimePicker::make('available_from')->seconds(false)->required(),
                DateTimePicker::make('available_to')->seconds(false)->required()->after('available_from'),
                Repeater::make('questions')
                    ->schema([
                        Textarea::make('question_text')->required()->rows(2)->columnSpanFull(),
                        TextInput::make('marks')->numeric()->default(1)->minValue(1)->required(),
                        Repeater::make('options')
                            ->schema([
                                TextInput::make('option_text')->required(),
                                Toggle::make('is_correct')->label('Correct')->inline(false),
                            ])
                            ->minItems(2)
                            ->defaultItems(2)
                            ->addActionLabel('Add option')
                            ->columnSpanFull(),
                    ])
                    ->minItems(1)
                    ->defaultItems(1)
                    ->addActionLabel('Add question')
                    ->helperText('Each question must have exactly one correct option.')
                    ->columnSpanFull(),
            ]);
    }
}
