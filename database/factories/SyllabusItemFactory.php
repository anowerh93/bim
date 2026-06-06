<?php

namespace Database\Factories;

use App\Models\Syllabus;
use App\Models\SyllabusItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SyllabusItem>
 */
class SyllabusItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'syllabus_id' => Syllabus::factory(),
            'title' => fake()->sentence(3),
            'description' => fake()->optional()->paragraph(),
            'order' => fake()->numberBetween(1, 10),
        ];
    }
}
