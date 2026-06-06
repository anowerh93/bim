<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class SubmitMcqRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // attempt eligibility is enforced in GradingService
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'answers' => ['required', 'array', 'min:1'],
            'answers.*.question_id' => ['required', 'integer'],
            'answers.*.option_id' => ['required', 'integer'],
            // Any client-sent "score" is intentionally not accepted here.
        ];
    }

    /**
     * Flatten the submitted answers into a question_id => option_id map.
     *
     * @return array<int, int>
     */
    public function selections(): array
    {
        return collect($this->validated('answers'))
            ->mapWithKeys(fn (array $a) => [(int) $a['question_id'] => (int) $a['option_id']])
            ->all();
    }
}
