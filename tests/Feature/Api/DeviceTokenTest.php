<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('registering a device token requires authentication', function () {
    $this->postJson('/api/v1/device-token', ['fcm_token' => 'abc'])->assertUnauthorized();
});

test('a user can register and clear their device token', function () {
    $user = User::factory()->student()->create(['fcm_token' => null]);
    Sanctum::actingAs($user);

    $this->postJson('/api/v1/device-token', ['fcm_token' => 'device-xyz'])->assertOk();
    expect($user->fresh()->fcm_token)->toBe('device-xyz');

    $this->deleteJson('/api/v1/device-token')->assertOk();
    expect($user->fresh()->fcm_token)->toBeNull();
});

test('the device token is required', function () {
    Sanctum::actingAs(User::factory()->student()->create());

    $this->postJson('/api/v1/device-token', [])
        ->assertStatus(422)
        ->assertJsonValidationErrors('fcm_token');
});
