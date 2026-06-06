<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * When a batch meets.
 */
enum Shift: string implements HasLabel
{
    case Day = 'day';
    case Evening = 'evening';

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
