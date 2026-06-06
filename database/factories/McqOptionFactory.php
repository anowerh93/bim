<?php

namespace Database\Factories;

use App\Models\McqOption;
use App\Models\McqQuestion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<McqOption>
 */
class McqOptionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'mcq_question_id' => McqQuestion::factory(),
            'option_text' => fake()->words(2, true),
            'is_correct' => false,
            'order' => fake()->numberBetween(1, 4),
        ];
    }

    public function correct(): static
    {
        return $this->state(fn () => ['is_correct' => true]);
    }
}
