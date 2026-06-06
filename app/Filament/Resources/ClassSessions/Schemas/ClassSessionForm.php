<?php

namespace App\Filament\Resources\ClassSessions\Schemas;

use App\Enums\ClassSessionStatus;
use App\Models\BatchSubject;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Schemas\Schema;

class ClassSessionForm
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
                TextInput::make('topic')
                    ->maxLength(255),
                DatePicker::make('scheduled_date')
                    ->required(),
                TimePicker::make('start_time')
                    ->seconds(false)
                    ->required(),
                TimePicker::make('end_time')
                    ->seconds(false),
                TextInput::make('room')
                    ->maxLength(255),
                Select::make('status')
                    ->options(ClassSessionStatus::class)
                    ->default(ClassSessionStatus::Scheduled->value)
                    ->required(),
            ]);
    }
}
