<?php

use App\Models\User;

it('blocks non-admin users from admin routes', function () {
    $user = User::factory()->create(['role' => 'guru']);

    $this->actingAs($user)
        ->get('/admin/dashboard')
        ->assertForbidden();
});

it('blocks non-teacher users from teacher routes', function () {
    $user = User::factory()->create(['role' => 'siswa']);

    $this->actingAs($user)
        ->get('/teacher/dashboard')
        ->assertForbidden();
});

it('blocks non-student users from student routes', function () {
    $user = User::factory()->create(['role' => 'guru']);

    $this->actingAs($user)
        ->get('/student/dashboard')
        ->assertForbidden();
});
