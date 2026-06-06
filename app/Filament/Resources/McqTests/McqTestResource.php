<?php

namespace App\Filament\Resources\McqTests;

use App\Filament\Resources\McqTests\Pages\CreateMcqTest;
use App\Filament\Resources\McqTests\Pages\EditMcqTest;
use App\Filament\Resources\McqTests\Pages\ListMcqTests;
use App\Filament\Resources\McqTests\Schemas\McqTestForm;
use App\Filament\Resources\McqTests\Tables\McqTestsTable;
use App\Models\McqTest;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class McqTestResource extends Resource
{
    protected static ?string $model = McqTest::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Academics';

    protected static ?string $navigationLabel = 'MCQ Tests';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-check';

    public static function form(Schema $schema): Schema
    {
        return McqTestForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return McqTestsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\AttemptsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMcqTests::route('/'),
            'create' => CreateMcqTest::route('/create'),
            'edit' => EditMcqTest::route('/{record}/edit'),
        ];
    }
}
