<?php

namespace Database\Factories;

use App\Models\Batch;
use App\Models\BatchSubject;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BatchSubject>
 */
class BatchSubjectFactory extends Factory
{
    public function definition(): array
    {
        return [
            'batch_id' => Batch::factory(),
            'subject_id' => Subject::factory(),
            'teacher_id' => User::factory()->teacher(),
        ];
    }

    public function unassigned(): static
    {
        return $this->state(fn (array $attributes) => ['teacher_id' => null]);
    }
}
