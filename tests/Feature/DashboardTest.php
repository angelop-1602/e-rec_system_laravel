<?php

use App\AppRole;
use App\Models\User;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

test('chair users are redirected from dashboard to chair workspace', function () {
    $user = User::factory()->create();
    $user->assignRole(AppRole::Chair);
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('rec.chair.dashboard', absolute: false));
});

test('reviewer users are redirected from dashboard to reviewer workspace', function () {
    $user = User::factory()->create();
    $user->assignRole(AppRole::Reviewer);
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('rec.reviewer.assignments.index', absolute: false));
});
