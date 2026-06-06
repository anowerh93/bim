<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('only active admins may access the Filament panel', function () {
    expect(User::factory()->admin()->create()->canAccessPanel(filament()->getPanel('admin')))->toBeTrue()
        ->and(User::factory()->teacher()->create()->canAccessPanel(filament()->getPanel('admin')))->toBeFalse()
        ->and(User::factory()->student()->create()->canAccessPanel(filament()->getPanel('admin')))->toBeFalse()
        ->and(User::factory()->admin()->inactive()->create()->canAccessPanel(filament()->getPanel('admin')))->toBeFalse();
});

test('an admin can open a structure resource page', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get('/admin/campuses')
        ->assertOk();
});

test('a teacher is forbidden from the admin panel', function () {
    $teacher = User::factory()->teacher()->create();

    $this->actingAs($teacher)
        ->get('/admin/campuses')
        ->assertForbidden();
});
