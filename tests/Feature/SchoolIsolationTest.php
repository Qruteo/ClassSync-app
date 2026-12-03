<?php

use App\Models\ClassRoom;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

it('scopes school records to the authenticated user and overwrites submitted tenant ids', function () {
    $user = User::factory()->create(['role' => 'admin']);
    DB::table('users')->where('id', $user->id)->update(['school_id' => 41]);
    $user->refresh();

    ClassRoom::withoutGlobalScopes()->forceCreate([
        'name' => 'School 41 class',
        'school_id' => 41,
    ]);
    ClassRoom::withoutGlobalScopes()->forceCreate([
        'name' => 'School 42 class',
        'school_id' => 42,
    ]);

    $this->actingAs($user);

    expect(ClassRoom::query()->pluck('name')->all())->toBe(['School 41 class']);

    $created = ClassRoom::create([
        'name' => 'New class',
        'school_id' => 42,
    ]);

    expect($created->school_id)->toBe(41);
});

it('keeps unassigned tenant access isolated to legacy null-school records', function () {
    $user = User::factory()->create(['role' => 'admin']);

    ClassRoom::withoutGlobalScopes()->forceCreate([
        'name' => 'Legacy class',
        'school_id' => null,
    ]);
    ClassRoom::withoutGlobalScopes()->forceCreate([
        'name' => 'Assigned class',
        'school_id' => 41,
    ]);

    $this->actingAs($user);

    expect(ClassRoom::query()->pluck('name')->all())->toBe(['Legacy class']);
});

it('allows super administrators to query across schools', function () {
    $superAdmin = User::factory()->create(['role' => 'superadmin']);

    ClassRoom::withoutGlobalScopes()->forceCreate([
        'name' => 'School 41 class',
        'school_id' => 41,
    ]);
    ClassRoom::withoutGlobalScopes()->forceCreate([
        'name' => 'School 42 class',
        'school_id' => 42,
    ]);

    $this->actingAs($superAdmin);

    expect(ClassRoom::query()->count())->toBe(2);
});

it('rehydrates an authenticated user from the session without recursing through tenant scope', function () {
    $admin = User::factory()->create([
        'email' => 'tenant-admin@example.test',
        'role' => 'admin',
    ]);
    DB::table('users')->where('id', $admin->id)->update(['school_id' => 41]);

    $this->post('/login', [
        'email' => $admin->email,
        'password' => 'password',
        'role' => 'admin',
    ])->assertRedirect(route('admin.dashboard', absolute: false));

    Auth::forgetGuards();

    $this->get('/')
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($admin);
});
