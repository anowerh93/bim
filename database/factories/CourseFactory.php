<?php

namespace Database\Factories;

use App\Enums\CourseType;
use App\Enums\Status;
use App\Models\Course;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Course>
 */
class CourseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => strtoupper(Str::random(6)),
            'title' => fake()->unique()->catchPhrase(),
            'type' => fake()->randomElement(CourseType::cases()),
            'duration_months' => fake()->randomElement([6, 12, 18, 24]),
            'description' => fake()->optional()->paragraph(),
            'status' => Status::Active,
        ];
    }
}
