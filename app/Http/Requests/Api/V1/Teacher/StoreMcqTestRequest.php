<?php

namespace App\Http\Requests\Api\V1\Teacher;

use Illuminate\Foundation\Http\FormRequest;

class StoreMcqTestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // offering ownership enforced in the controller
    }

    /**
     * Structural validation only. The "exactly one correct option per question"
     * rule lives in McqService (single source of truth).
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'batch_subject_id' => ['required', 'integer', 'exists:batch_subjects,id'],
            'title' => ['required', 'string', 'max:255'],
            'instructions' => ['nullable', 'string'],
            'duration_minutes' => ['nullable', 'integer', 'min:0'],
            'available_from' => ['required', 'date'],
            'available_to' => ['required', 'date', 'after:available_from'],
            'questions' => ['required', 'array', 'min:1'],
            'questions.*.question_text' => ['required', 'string'],
            'questions.*.marks' => ['nullable', 'integer', 'min:1'],
            'questions.*.options' => ['required', 'array', 'min:2'],
            'questions.*.options.*.option_text' => ['required', 'string'],
            'questions.*.options.*.is_correct' => ['boolean'],
        ];
    }
}
