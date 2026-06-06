<?php

namespace Database\Factories;

use App\Enums\NoticeScope;
use App\Models\Notice;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Notice>
 */
class NoticeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'author_id' => User::factory()->admin(),
            'title' => fake()->sentence(5),
            'body' => fake()->paragraph(),
            'scope' => NoticeScope::Institute,
            'scope_id' => null,
            'published_at' => null, // draft by default
        ];
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes) => ['published_at' => now()]);
    }

    public function forScope(NoticeScope $scope, ?int $scopeId): static
    {
        return $this->state(fn (array $attributes) => [
            'scope' => $scope,
            'scope_id' => $scopeId,
        ]);
    }
}
