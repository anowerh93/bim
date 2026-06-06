<?php

namespace App\Filament\Resources\Notices\Schemas;

use App\Enums\NoticeScope;
use App\Models\Batch;
use App\Models\BatchSubject;
use App\Models\Campus;
use App\Models\Course;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class NoticeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->required()
                    ->maxLength(255),
                Textarea::make('body')
                    ->required()
                    ->rows(5)
                    ->columnSpanFull(),
                Select::make('scope')
                    ->options(NoticeScope::class)
                    ->default(NoticeScope::Institute->value)
                    ->live()
                    ->afterStateUpdated(fn (callable $set) => $set('scope_id', null))
                    ->required(),
                Select::make('scope_id')
                    ->label('Target')
                    ->options(fn (Get $get): array => self::targetOptions($get('scope')))
                    ->searchable()
                    ->visible(fn (Get $get): bool => self::scopeRequiresTarget($get('scope')))
                    ->required(fn (Get $get): bool => self::scopeRequiresTarget($get('scope'))),
            ]);
    }

    private static function scopeRequiresTarget(mixed $scope): bool
    {
        return $scope instanceof NoticeScope
            ? $scope->requiresTarget()
            : ($scope !== null && NoticeScope::tryFrom($scope)?->requiresTarget() === true);
    }

    /**
     * @return array<int|string, string>
     */
    private static function targetOptions(mixed $scope): array
    {
        $scope = $scope instanceof NoticeScope ? $scope : NoticeScope::tryFrom((string) $scope);

        return match ($scope) {
            NoticeScope::Campus => Campus::query()->orderBy('name')->pluck('name', 'id')->all(),
            NoticeScope::Course => Course::query()->orderBy('title')->pluck('title', 'id')->all(),
            NoticeScope::Batch => Batch::query()->orderBy('name')->pluck('name', 'id')->all(),
            NoticeScope::BatchSubject => BatchSubject::query()
                ->with(['batch', 'subject'])
                ->get()
                ->mapWithKeys(fn (BatchSubject $bs) => [
                    $bs->id => "{$bs->batch?->name} — {$bs->subject?->title}",
                ])
                ->all(),
            default => [],
        };
    }
}
