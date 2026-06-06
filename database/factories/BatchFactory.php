<?php

namespace Database\Factories;

use App\Enums\BatchStatus;
use App\Enums\Shift;
use App\Models\Batch;
use App\Models\Campus;
use App\Models\Course;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Batch>
 */
class BatchFactory extends Factory
{
    public function definition(): array
    {
        return [
            'course_id' => Course::factory(),
            'campus_id' => Campus::factory(),
            'name' => fake()->unique()->bothify('Batch ##??'),
            'session' => fake()->randomElement(['Jan 2026', 'Jul 2026']),
            'shift' => fake()->randomElement(Shift::cases()),
            'start_date' => now()->startOfMonth(),
            'end_date' => now()->addMonths(12),
            'status' => BatchStatus::Running,
        ];
    }
}
