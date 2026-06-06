<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    /**
     * Login is a public endpoint — no prior authorization required.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // student_id, email, or phone — resolved server-side.
            'identifier' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
            // Optional: app registers its FCM device token on login.
            'fcm_token' => ['nullable', 'string', 'max:512'],
        ];
    }
}
