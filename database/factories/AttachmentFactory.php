<?php

namespace Database\Factories;

use App\Models\Attachment;
use App\Models\BatchSubject;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Attachment>
 */
class AttachmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'attachable_type' => BatchSubject::class,
            'attachable_id' => BatchSubject::factory(),
            'path' => 'attachments/'.Str::random(40).'.pdf',
            'original_name' => fake()->words(2, true).'.pdf',
            'mime' => 'application/pdf',
            'size' => fake()->numberBetween(1000, 5_000_000),
            'uploaded_by' => User::factory()->teacher(),
        ];
    }
}
