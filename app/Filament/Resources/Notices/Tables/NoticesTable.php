<?php

namespace App\Filament\Resources\Notices\Tables;

use App\Models\Notice;
use App\Services\Notice\NoticeService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class NoticesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->searchable()
                    ->limit(40),
                TextColumn::make('scope')
                    ->badge()
                    ->sortable(),
                TextColumn::make('author.name')
                    ->searchable()
                    ->toggleable(),
                IconColumn::make('published_at')
                    ->label('Published')
                    ->boolean(),
                TextColumn::make('published_at')
                    ->label('Published at')
                    ->dateTime()
                    ->placeholder('Draft')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                TrashedFilter::make(),
            ])
            ->recordActions([
                Action::make('publish')
                    ->label('Publish')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalDescription('Publish this notice and queue push notifications to its recipients?')
                    ->visible(fn (Notice $record): bool => ! $record->isPublished())
                    ->action(function (Notice $record): void {
                        app(NoticeService::class)->publish($record);

                        Notification::make()
                            ->title('Notice published — push queued.')
                            ->success()
                            ->send();
                    }),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
