<?php

namespace App\Enums;

/**
 * The three identities in the system. Admins live on the web (Filament),
 * teachers and students on the mobile app. Drives all access decisions.
 */
enum Role: string
{
    case Admin = 'admin';
    case Teacher = 'teacher';
    case Student = 'student';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Teacher => 'Teacher',
            self::Student => 'Student',
        };
    }
}
