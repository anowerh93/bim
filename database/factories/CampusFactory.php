<?php

namespace Database\Factories;

use App\Enums\Status;
use App\Models\Campus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Campus>
 */
class CampusFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->randomElement(['Dhaka', 'Chattogram', 'Khulna', 'Rajshahi']).' Campus',
            'address' => fake()->address(),
            'status' => Status::Active,
        ];
    }
}
