<?php

namespace App\Filament\Resources\BatchSubjects;

use App\Filament\Resources\BatchSubjects\Pages\CreateBatchSubject;
use App\Filament\Resources\BatchSubjects\Pages\EditBatchSubject;
use App\Filament\Resources\BatchSubjects\Pages\ListBatchSubjects;
use App\Filament\Resources\BatchSubjects\Schemas\BatchSubjectForm;
use App\Filament\Resources\BatchSubjects\Tables\BatchSubjectsTable;
use App\Models\BatchSubject;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class BatchSubjectResource extends Resource
{
    protected static ?string $model = BatchSubject::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Structure';

    protected static ?int $navigationSort = 6;

    protected static ?string $navigationLabel = 'Teacher Assignments';

    protected static ?string $modelLabel = 'teacher assignment';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return BatchSubjectForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return BatchSubjectsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\AttachmentsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBatchSubjects::route('/'),
            'create' => CreateBatchSubject::route('/create'),
            'edit' => EditBatchSubject::route('/{record}/edit'),
        ];
    }
}
