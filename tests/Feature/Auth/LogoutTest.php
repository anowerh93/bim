<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('the authenticated user endpoint requires a token', function () {
    $this->getJson('/api/v1/user')->assertUnauthorized();
});

test('logout revokes only the current access token', function () {
    $user = User::factory()->student()->create();

    // Two device tokens; we authenticate as the first.
    $first = $user->createToken('device-1')->plainTextToken;
    $user->createToken('device-2');

    expect($user->tokens()->count())->toBe(2);

    $this->withHeader('Authorization', "Bearer {$first}")
        ->postJson('/api/v1/logout')
        ->assertOk()
        ->assertJson(['message' => 'Logged out.']);

    // Only the current token is gone; the other device stays logged in.
    expect($user->fresh()->tokens()->count())->toBe(1);
});

test('an authenticated user can read their own profile', function () {
    $user = User::factory()->teacher()->create();

    Sanctum::actingAs($user);

    $this->getJson('/api/v1/user')
        ->assertOk()
        ->assertJsonPath('id', $user->id);
});
