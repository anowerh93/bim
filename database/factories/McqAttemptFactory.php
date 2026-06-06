<?php

namespace Database\Factories;

use App\Models\McqAttempt;
use App\Models\McqTest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<McqAttempt>
 */
class McqAttemptFactory extends Factory
{
    public function definition(): array
    {
        return [
            'mcq_test_id' => McqTest::factory(),
            'user_id' => User::factory()->student(),
            'started_at' => now(),
            'submitted_at' => now(),
            'score' => 0,
        ];
    }
}
