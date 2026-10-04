<?php

use App\Models\User;

it('returns a successful response', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
});

it('redirects authenticated users from the home page to their role dashboard', function () {
    $user = User::factory()->create(['role' => 'admin']);

    $this->actingAs($user)
        ->get('/')
        ->assertRedirect(route('dashboard', absolute: false));

    $this->get('/dashboard')
        ->assertRedirect(route('admin.dashboard', absolute: false));
});
