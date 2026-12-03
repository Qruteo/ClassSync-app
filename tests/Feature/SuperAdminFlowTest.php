<?php

use App\Models\ClassRoom;
use App\Models\User;
use Illuminate\Support\Facades\DB;

it('logs superadmins in to their distinct dashboard and routes dashboard by persisted role', function () {
    $superAdmin = User::factory()->create([
        'name' => 'Platform Owner',
        'role' => 'superadmin',
    ]);

    $this->post('/login', [
        'email' => $superAdmin->email,
        'password' => 'password',
        'role' => 'superadmin',
    ])->assertRedirect(route('superadmin.dashboard', absolute: false));

    $this->assertAuthenticatedAs($superAdmin);

    $this->get('/dashboard')
        ->assertRedirect(route('superadmin.dashboard', absolute: false));
});

it('keeps tenant admins isolated and denies them the superadmin dashboard', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    DB::table('users')->where('id', $admin->id)->update(['school_id' => 41]);
    $admin->refresh();

    $localStudent = User::factory()->create([
        'name' => 'Local School Student',
        'role' => 'siswa',
    ]);
    $otherStudent = User::factory()->create([
        'name' => 'Other School Student',
        'role' => 'siswa',
    ]);
    DB::table('users')->where('id', $localStudent->id)->update(['school_id' => 41]);
    DB::table('users')->where('id', $otherStudent->id)->update(['school_id' => 42]);

    $this->actingAs($admin)
        ->get('/admin/siswa')
        ->assertOk()
        ->assertSee('Local School Student')
        ->assertDontSee('Other School Student');

    $this->get(route('superadmin.dashboard'))
        ->assertForbidden();
});

it('shows cross-school totals and permits superadmin management through admin routes', function () {
    $superAdmin = User::factory()->create(['role' => 'superadmin']);
    $firstStudent = User::factory()->create([
        'name' => 'School One Student',
        'role' => 'siswa',
    ]);
    $secondStudent = User::factory()->create([
        'name' => 'School Two Student',
        'role' => 'siswa',
    ]);
    DB::table('users')->where('id', $firstStudent->id)->update(['school_id' => 41]);
    DB::table('users')->where('id', $secondStudent->id)->update(['school_id' => 42]);

    ClassRoom::withoutGlobalScopes()->forceCreate([
        'name' => 'School One Class',
        'school_id' => 41,
    ]);
    ClassRoom::withoutGlobalScopes()->forceCreate([
        'name' => 'School Two Class',
        'school_id' => 42,
    ]);

    $this->actingAs($superAdmin)
        ->get(route('superadmin.dashboard'))
        ->assertOk()
        ->assertViewHas('totalSiswa', 2)
        ->assertViewHas('totalKelas', 2);

    $this->get(route('admin.siswa'))
        ->assertOk()
        ->assertSee('School One Student')
        ->assertSee('School Two Student');

    $this->get(route('teacher.dashboard'))->assertForbidden();
    $this->get(route('student.dashboard'))->assertForbidden();

    $this->put(route('admin.siswa.update', $secondStudent), [
        'name' => 'Updated Cross-School Student',
        'email' => $secondStudent->email,
    ])->assertRedirect(route('admin.siswa', absolute: false));

    expect($secondStudent->fresh()->name)->toBe('Updated Cross-School Student');
});
