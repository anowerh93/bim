<?php

namespace Database\Factories;

use App\Models\McqQuestion;
use App\Models\McqTest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<McqQuestion>
 */
class McqQuestionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'mcq_test_id' => McqTest::factory(),
            'question_text' => fake()->sentence().'?',
            'marks' => 1,
            'order' => fake()->numberBetween(1, 10),
        ];
    }

    /**
     * Create the question with N options, exactly one correct (the first).
     */
    public function withOptions(int $count = 4): static
    {
        return $this->afterCreating(function (McqQuestion $question) use ($count) {
            for ($i = 0; $i < $count; $i++) {
                $question->options()->create([
                    'option_text' => fake()->words(2, true),
                    'is_correct' => $i === 0,
                    'order' => $i + 1,
                ]);
            }
        });
    }
}
