<?php

namespace App\Filament\Resources\Syllabi;

use App\Filament\Resources\Syllabi\Pages\CreateSyllabus;
use App\Filament\Resources\Syllabi\Pages\EditSyllabus;
use App\Filament\Resources\Syllabi\Pages\ListSyllabi;
use App\Filament\Resources\Syllabi\Schemas\SyllabusForm;
use App\Filament\Resources\Syllabi\Tables\SyllabiTable;
use App\Models\Syllabus;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class SyllabusResource extends Resource
{
    protected static ?string $model = Syllabus::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Academics';

    protected static ?string $recordTitleAttribute = 'id';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-book-open';

    public static function form(Schema $schema): Schema
    {
        return SyllabusForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SyllabiTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSyllabi::route('/'),
            'create' => CreateSyllabus::route('/create'),
            'edit' => EditSyllabus::route('/{record}/edit'),
        ];
    }
}
