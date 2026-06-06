<?php

use App\Models\McqTest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('an admin can open the MCQ tests list and builder', function () {
    $admin = User::factory()->admin()->create();
    McqTest::factory()->create();

    $this->actingAs($admin)->get('/admin/mcq-tests')->assertOk();
    $this->actingAs($admin)->get('/admin/mcq-tests/create')->assertOk();
});

test('a teacher cannot reach the admin MCQ resource', function () {
    $this->actingAs(User::factory()->teacher()->create())
        ->get('/admin/mcq-tests')
        ->assertForbidden();
});
