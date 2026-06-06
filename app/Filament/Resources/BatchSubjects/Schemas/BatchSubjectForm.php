<?php

namespace App\Filament\Resources\BatchSubjects\Schemas;

use App\Enums\Role;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class BatchSubjectForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('batch_id')
                    ->relationship('batch', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('subject_id')
                    ->relationship('subject', 'title')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('teacher_id')
                    ->label('Teacher')
                    ->relationship(
                        'teacher',
                        'name',
                        fn (Builder $query) => $query->where('role', Role::Teacher->value),
                    )
                    ->searchable()
                    ->preload(),
            ]);
    }
}
