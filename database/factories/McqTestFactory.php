<?php

namespace Database\Factories;

use App\Models\BatchSubject;
use App\Models\McqTest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<McqTest>
 */
class McqTestFactory extends Factory
{
    public function definition(): array
    {
        return [
            'batch_subject_id' => BatchSubject::factory(),
            'created_by' => User::factory()->teacher(),
            'title' => fake()->sentence(4),
            'instructions' => fake()->optional()->paragraph(),
            'total_marks' => 0,
            'duration_minutes' => null,
            'available_from' => now()->subDay(),
            'available_to' => now()->addDays(7),
            'is_published' => true,
            'answers_released_at' => null,
        ];
    }

    public function unpublished(): static
    {
        return $this->state(fn () => ['is_published' => false]);
    }

    /** Open right now. */
    public function availableNow(): static
    {
        return $this->state(fn () => [
            'is_published' => true,
            'available_from' => now()->subHour(),
            'available_to' => now()->addHour(),
        ]);
    }

    /** Window already closed. */
    public function closed(): static
    {
        return $this->state(fn () => [
            'is_published' => true,
            'available_from' => now()->subDays(2),
            'available_to' => now()->subDay(),
        ]);
    }

    /** Window not open yet. */
    public function upcoming(): static
    {
        return $this->state(fn () => [
            'is_published' => true,
            'available_from' => now()->addDay(),
            'available_to' => now()->addDays(2),
        ]);
    }

    public function answersReleased(): static
    {
        return $this->closed()->state(fn () => ['answers_released_at' => now()]);
    }
}
