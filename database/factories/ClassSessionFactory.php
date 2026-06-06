<?php

namespace Database\Factories;

use App\Enums\ClassSessionStatus;
use App\Models\BatchSubject;
use App\Models\ClassSession;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClassSession>
 */
class ClassSessionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'batch_subject_id' => BatchSubject::factory(),
            'topic' => fake()->sentence(3),
            'scheduled_date' => now()->addDays(fake()->numberBetween(1, 30))->toDateString(),
            'start_time' => '18:00',
            'end_time' => '19:30',
            'room' => 'Room '.fake()->numberBetween(101, 410),
            'status' => ClassSessionStatus::Scheduled,
        ];
    }

    public function held(): static
    {
        return $this->state(fn (array $attributes) => ['status' => ClassSessionStatus::Held]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => ['status' => ClassSessionStatus::Cancelled]);
    }
}
