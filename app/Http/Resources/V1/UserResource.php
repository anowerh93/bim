<?php

namespace App\Http\Resources\V1;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * The shape of a user as the app sees it. Never includes password,
     * remember_token, or fcm_token.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'role' => $this->role->value,
            'student_id' => $this->student_id,
            'email' => $this->email,
            'phone' => $this->phone,
            'designation' => $this->designation,
            'registration_no' => $this->registration_no,
            'status' => $this->status->value,
        ];
    }
}
