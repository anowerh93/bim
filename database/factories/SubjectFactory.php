<?php

namespace Database\Factories;

use App\Models\Course;
use App\Models\Subject;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Subject>
 */
class SubjectFactory extends Factory
{
    public function definition(): array
    {
        return [
            'course_id' => Course::factory(),
            'code' => (string) fake()->unique()->numberBetween(101, 599),
            'title' => fake()->unique()->sentence(3),
            'credit' => fake()->randomElement([2.0, 3.0, 4.0]),
            'marks' => 100,
            'part' => fake()->randomElement(['Part-I', 'Part-II']),
            'order' => fake()->numberBetween(1, 10),
        ];
    }
}
