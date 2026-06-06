<?php

namespace App\Filament\Resources\Enrollments\Schemas;

use App\Enums\EnrollmentStatus;
use App\Enums\Role;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class EnrollmentForm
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
                Select::make('user_id')
                    ->label('Student')
                    ->relationship(
                        'student',
                        'name',
                        fn (Builder $query) => $query->where('role', Role::Student->value),
                    )
                    ->getOptionLabelFromRecordUsing(
                        fn (User $record) => trim("{$record->name} ({$record->student_id})"),
                    )
                    ->searchable(['name', 'student_id'])
                    ->preload()
                    ->required(),
                TextInput::make('roll_no'),
                Select::make('status')
                    ->options(EnrollmentStatus::class)
                    ->default('active')
                    ->required(),
            ]);
    }
}
