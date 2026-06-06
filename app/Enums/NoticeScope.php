<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Who a notice targets. `scope_id` holds the id of the campus/course/batch/
 * batch_subject being targeted, and is null when scope is Institute.
 */
enum NoticeScope: string implements HasLabel
{
    case Institute = 'institute';
    case Campus = 'campus';
    case Course = 'course';
    case Batch = 'batch';
    case BatchSubject = 'batch_subject';

    public function label(): string
    {
        return match ($this) {
            self::Institute => 'Institute-wide',
            self::Campus => 'Campus',
            self::Course => 'Course',
            self::Batch => 'Batch',
            self::BatchSubject => 'Class (batch subject)',
        };
    }

    public function getLabel(): string
    {
        return $this->label();
    }

    /**
     * Whether this scope requires a scope_id (everything except institute-wide).
     */
    public function requiresTarget(): bool
    {
        return $this !== self::Institute;
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $case) => [$case->value => $case->label()])
            ->all();
    }
}
