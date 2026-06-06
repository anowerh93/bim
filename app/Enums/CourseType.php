<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Programme category in the BIM catalogue.
 */
enum CourseType: string implements HasLabel
{
    case Pgd = 'pgd';
    case Diploma = 'diploma';
    case Short = 'short';
    case Acba = 'acba';

    public function label(): string
    {
        return match ($this) {
            self::Pgd => 'Post Graduate Diploma',
            self::Diploma => 'Diploma',
            self::Short => 'Short Course',
            self::Acba => 'ACBA',
        };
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
