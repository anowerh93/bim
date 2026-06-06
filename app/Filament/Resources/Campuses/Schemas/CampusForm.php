<?php

namespace App\Filament\Resources\Campuses\Schemas;

use App\Enums\Status;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class CampusForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required(),
                TextInput::make('address'),
                Select::make('status')
                    ->options(Status::class)
                    ->default('active')
                    ->required(),
            ]);
    }
}
