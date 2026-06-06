<?php

namespace App\Filament\Resources\McqTests\Tables;

use App\Models\McqTest;
use App\Services\Mcq\McqService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class McqTestsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->searchable()->limit(40),
                TextColumn::make('batchSubject.batch.name')->label('Batch')->searchable(),
                TextColumn::make('batchSubject.subject.title')->label('Subject')->searchable(),
                TextColumn::make('total_marks')->numeric()->sortable(),
                TextColumn::make('attempts_count')->counts('attempts')->label('Attempts'),
                IconColumn::make('is_published')->label('Published')->boolean(),
                TextColumn::make('available_to')->label('Closes')->dateTime()->sortable(),
                IconColumn::make('answers_released_at')->label('Answers released')->boolean(),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                Action::make('publish')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (McqTest $record): bool => ! $record->is_published)
                    ->action(function (McqTest $record): void {
                        app(McqService::class)->publish($record);
                        Notification::make()->title('Test published.')->success()->send();
                    }),
                Action::make('releaseAnswers')
                    ->label('Release answers')
                    ->icon('heroicon-o-lock-open')
                    ->requiresConfirmation()
                    ->modalDescription('Make the answer key visible to students who attempted. Only do this after the window has closed.')
                    ->visible(fn (McqTest $record): bool => $record->hasClosed() && $record->answers_released_at === null)
                    ->action(function (McqTest $record): void {
                        app(McqService::class)->releaseAnswers($record);
                        Notification::make()->title('Answers released.')->success()->send();
                    }),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
