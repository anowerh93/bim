<?php

namespace App\Filament\Resources\Syllabi\Schemas;

use App\Models\BatchSubject;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class SyllabusForm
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
                    ->unique(ignoreRecord: true)
                    ->required(),
                Textarea::make('overview')
                    ->rows(4)
                    ->columnSpanFull(),
                Repeater::make('items')
                    ->relationship()
                    ->schema([
                        TextInput::make('title')->required()->maxLength(255),
                        Textarea::make('description')->rows(2),
                        TextInput::make('order')->numeric()->default(0),
                    ])
                    ->orderColumn('order')
                    ->defaultItems(0)
                    ->columnSpanFull()
                    ->addActionLabel('Add syllabus item'),
            ]);
    }
}
