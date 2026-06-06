<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('a student logs in with their student_id and receives a token + role', function () {
    $student = User::factory()->student()->create([
        'student_id' => 'BIM-555001',
        'password' => 'secret-pass',
    ]);

    $response = $this->postJson('/api/v1/login', [
        'identifier' => 'BIM-555001',
        'password' => 'secret-pass',
    ]);

    $response->assertOk()
        ->assertJsonStructure(['token', 'user' => ['id', 'name', 'role', 'student_id']])
        ->assertJsonPath('user.role', 'student')
        ->assertJsonPath('user.id', $student->id);

    // Token output must never leak secrets.
    $response->assertJsonMissingPath('user.password')
        ->assertJsonMissingPath('user.fcm_token');

    expect($student->tokens()->count())->toBe(1);
});

test('a teacher logs in with email or phone', function () {
    User::factory()->teacher()->create([
        'email' => 'karim@bim.test',
        'phone' => '01711111111',
        'password' => 'secret-pass',
    ]);

    $this->postJson('/api/v1/login', [
        'identifier' => 'karim@bim.test',
        'password' => 'secret-pass',
    ])->assertOk()->assertJsonPath('user.role', 'teacher');

    $this->postJson('/api/v1/login', [
        'identifier' => '01711111111',
        'password' => 'secret-pass',
    ])->assertOk()->assertJsonPath('user.role', 'teacher');
});

test('wrong password is rejected with a generic 422 message', function () {
    User::factory()->student()->create([
        'student_id' => 'BIM-555002',
        'password' => 'secret-pass',
    ]);

    $this->postJson('/api/v1/login', [
        'identifier' => 'BIM-555002',
        'password' => 'wrong-pass',
    ])->assertStatus(422)->assertJsonValidationErrors('identifier');
});

test('an unknown identifier is rejected with the same generic error', function () {
    $this->postJson('/api/v1/login', [
        'identifier' => 'does-not-exist',
        'password' => 'whatever',
    ])->assertStatus(422)->assertJsonValidationErrors('identifier');
});

test('an inactive account cannot log in', function () {
    User::factory()->student()->inactive()->create([
        'student_id' => 'BIM-555003',
        'password' => 'secret-pass',
    ]);

    $this->postJson('/api/v1/login', [
        'identifier' => 'BIM-555003',
        'password' => 'secret-pass',
    ])->assertStatus(422);
});

test('login stores the provided fcm device token', function () {
    $student = User::factory()->student()->create([
        'student_id' => 'BIM-555004',
        'password' => 'secret-pass',
    ]);

    $this->postJson('/api/v1/login', [
        'identifier' => 'BIM-555004',
        'password' => 'secret-pass',
        'fcm_token' => 'device-token-abc',
    ])->assertOk();

    expect($student->fresh()->fcm_token)->toBe('device-token-abc');
});

test('login requires both identifier and password', function () {
    $this->postJson('/api/v1/login', [])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['identifier', 'password']);
});

test('there is no registration endpoint', function () {
    $this->postJson('/api/v1/register', [
        'name' => 'Hacker',
        'email' => 'hacker@bim.test',
        'password' => 'password',
    ])->assertStatus(404);
});
