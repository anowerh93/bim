<?php

namespace App\Filament\Resources\Courses\Schemas;

use App\Enums\CourseType;
use App\Enums\Status;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class CourseForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')
                    ->required()
                    ->unique(ignoreRecord: true),
                TextInput::make('title')
                    ->required(),
                Select::make('type')
                    ->options(CourseType::class)
                    ->required(),
                TextInput::make('duration_months')
                    ->numeric(),
                Textarea::make('description')
                    ->columnSpanFull(),
                Select::make('status')
                    ->options(Status::class)
                    ->default('active')
                    ->required(),
            ]);
    }
}
