<?php

namespace App\Services\Auth;

use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Domain logic for authenticating a user from a single login identifier.
 *
 * The mobile app sends one {identifier, password}. We resolve the identifier
 * against student_id (students) OR email/phone (teachers) — the single source
 * of truth for "who is logging in". Token issuance stays in the HTTP layer.
 */
class AuthService
{
    /**
     * Resolve and verify credentials. Returns the user on success.
     *
     * @throws ValidationException with a generic message (never reveal which
     *                             field was wrong, nor whether the user exists).
     */
    public function authenticate(string $identifier, string $password): User
    {
        $identifier = trim($identifier);

        $user = User::query()
            ->where('student_id', $identifier)
            ->orWhere('email', $identifier)
            ->orWhere('phone', $identifier)
            ->first();

        // Hash::check on a dummy when no user keeps timing roughly constant.
        $hash = $user?->password ?? '$2y$12$/invalidinvalidinvalidinvalidinvalidinvalidinvalidinva';

        if (! $user || ! Hash::check($password, $hash)) {
            throw ValidationException::withMessages([
                'identifier' => [trans('auth.failed')],
            ]);
        }

        if ($user->status !== UserStatus::Active) {
            throw ValidationException::withMessages([
                'identifier' => [trans('auth.failed')],
            ]);
        }

        return $user;
    }
}
