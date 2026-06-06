<?php

namespace App\Enums;

/**
 * Whether an account may authenticate. Inactive users are kept for audit
 * (see soft deletes) but cannot log in or access any panel.
 */
enum UserStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::Inactive => 'Inactive',
        };
    }
}
