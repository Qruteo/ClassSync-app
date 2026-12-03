<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

it('creates a superadmin from the local command without displaying the password', function () {
    $password = 'aB7!pass';

    $this->artisan('app:superadmin:create')
        ->expectsQuestion('Superadmin email', 'owner@example.test')
        ->expectsQuestion('Superadmin name', 'School Owner')
        ->expectsQuestion('Password for confirmation (8-72 characters)', $password)
        ->expectsQuestion('Confirm password', $password)
        ->expectsConfirmation('Create superadmin owner@example.test with access across all schools?', 'yes')
        ->expectsOutputToContain('The password was not displayed.')
        ->doesntExpectOutputToContain($password)
        ->assertExitCode(0);

    $user = User::query()->where('email', 'owner@example.test')->firstOrFail();

    expect($user->name)->toBe('School Owner')
        ->and($user->role)->toBe('superadmin')
        ->and($user->school_id)->toBeNull()
        ->and(Hash::check($password, $user->password))->toBeTrue();
});

it('clears the tenant when promoting an existing account to superadmin', function () {
    $user = User::factory()->create(['email' => 'existing@example.test']);
    DB::table('users')->where('id', $user->id)->update(['school_id' => 42]);

    $this->artisan('app:superadmin:create')
        ->expectsQuestion('Superadmin email', 'existing@example.test')
        ->expectsQuestion('Password for confirmation (8-72 characters)', 'another-long-password-2026')
        ->expectsQuestion('Confirm password', 'another-long-password-2026')
        ->expectsConfirmation('Promote existing@example.test with access across all schools?', 'yes')
        ->assertExitCode(0);

    expect($user->fresh()->role)->toBe('superadmin')
        ->and($user->fresh()->school_id)->toBeNull();
});
