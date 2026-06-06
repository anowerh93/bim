<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * A student's standing within a batch.
 */
enum EnrollmentStatus: string implements HasLabel
{
    case Active = 'active';
    case Dropped = 'dropped';
    case Completed = 'completed';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function getLabel(): string
    {
        return $this->label();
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
