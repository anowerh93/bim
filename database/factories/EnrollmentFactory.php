<?php

namespace Database\Factories;

use App\Enums\EnrollmentStatus;
use App\Models\Batch;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Enrollment>
 */
class EnrollmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'batch_id' => Batch::factory(),
            'user_id' => User::factory()->student(),
            'roll_no' => (string) fake()->unique()->numberBetween(1, 999),
            'status' => EnrollmentStatus::Active,
        ];
    }
}
