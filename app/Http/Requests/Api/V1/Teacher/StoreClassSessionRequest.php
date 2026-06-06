<?php

namespace App\Http\Requests\Api\V1\Teacher;

use App\Enums\ClassSessionStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreClassSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // offering ownership enforced by ScheduleService
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'topic' => ['nullable', 'string', 'max:255'],
            'scheduled_date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i'],
            'room' => ['nullable', 'string', 'max:255'],
            'status' => ['sometimes', Rule::enum(ClassSessionStatus::class)],
        ];
    }
}
