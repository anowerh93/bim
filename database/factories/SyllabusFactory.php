<?php

namespace Database\Factories;

use App\Models\BatchSubject;
use App\Models\Syllabus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Syllabus>
 */
class SyllabusFactory extends Factory
{
    public function definition(): array
    {
        return [
            'batch_subject_id' => BatchSubject::factory(),
            'overview' => fake()->paragraph(),
        ];
    }
}
