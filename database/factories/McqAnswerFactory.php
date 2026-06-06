<?php

namespace Database\Factories;

use App\Models\McqAnswer;
use App\Models\McqAttempt;
use App\Models\McqOption;
use App\Models\McqQuestion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<McqAnswer>
 */
class McqAnswerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'mcq_attempt_id' => McqAttempt::factory(),
            'mcq_question_id' => McqQuestion::factory(),
            'mcq_option_id' => McqOption::factory(),
            'is_correct' => false,
        ];
    }
}
