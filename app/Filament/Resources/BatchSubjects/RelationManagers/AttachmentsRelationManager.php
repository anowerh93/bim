<?php

namespace App\Filament\Resources\BatchSubjects\RelationManagers;

use App\Models\Attachment;
use App\Services\Material\MaterialService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\FileUpload;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class AttachmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'attachments';

    protected static ?string $title = 'Materials';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                // storeFiles(false) keeps the upload as a TemporaryUploadedFile so
                // MaterialService does the storing (validation + randomized name).
                FileUpload::make('file')
                    ->label('File')
                    ->storeFiles(false)
                    ->required()
                    ->maxSize(MaterialService::MAX_BYTES / 1024)
                    ->acceptedFileTypes(MaterialService::ALLOWED_MIME),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('original_name')
            ->columns([
                TextColumn::make('original_name')->label('Name')->searchable(),
                TextColumn::make('mime')->label('Type')->toggleable(),
                TextColumn::make('size')
                    ->label('Size')
                    ->formatStateUsing(fn (int $state) => number_format($state / 1024, 0).' KB'),
                TextColumn::make('uploader.name')->label('Uploaded by')->toggleable(),
                TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Upload material')
                    ->using(function (array $data, RelationManager $livewire): Model {
                        return app(MaterialService::class)->attach(
                            file: $data['file'],
                            attachable: $livewire->getOwnerRecord(),
                            actor: auth()->user(),
                        );
                    }),
            ])
            ->recordActions([
                Action::make('download')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->action(fn (Attachment $record) => Storage::disk(MaterialService::DISK)
                        ->download($record->path, $record->original_name)),
                DeleteAction::make()
                    ->using(fn (Attachment $record) => app(MaterialService::class)
                        ->delete($record, auth()->user())),
            ])
            ->toolbarActions([
                BulkActionGroup::make([]),
            ]);
    }
}
