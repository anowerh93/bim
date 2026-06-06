<?php

namespace App\Filament\Resources\Batches\Schemas;

use App\Enums\BatchStatus;
use App\Enums\Shift;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class BatchForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('course_id')
                    ->relationship('course', 'title')
                    ->required(),
                Select::make('campus_id')
                    ->relationship('campus', 'name')
                    ->required(),
                TextInput::make('name')
                    ->required(),
                TextInput::make('session')
                    ->required(),
                Select::make('shift')
                    ->options(Shift::class)
                    ->required(),
                DatePicker::make('start_date'),
                DatePicker::make('end_date'),
                Select::make('status')
                    ->options(BatchStatus::class)
                    ->default('upcoming')
                    ->required(),
            ]);
    }
}
