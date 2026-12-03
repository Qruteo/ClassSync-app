<?php

use App\Models\ClassRoom;
use App\Models\ClassSession;
use App\Models\Schedule;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeacherCodeSubject;
use App\Models\User;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => 'admin']);
    $localTeacherUser = User::factory()->create(['role' => 'guru', 'name' => 'Local Teacher']);
    $foreignTeacherUser = User::factory()->create(['role' => 'guru', 'name' => 'Foreign Teacher']);
    $this->student = User::factory()->create(['role' => 'siswa', 'name' => 'Local Student']);

    DB::table('users')->where('id', $this->admin->id)->update(['school_id' => 41]);
    DB::table('users')->where('id', $localTeacherUser->id)->update(['school_id' => 41]);
    DB::table('users')->where('id', $foreignTeacherUser->id)->update(['school_id' => 42]);
    DB::table('users')->where('id', $this->student->id)->update(['school_id' => 41]);
    $this->admin->refresh();
    $localTeacherUser->refresh();
    $foreignTeacherUser->refresh();
    $this->student->refresh();

    $this->localTeacher = Teacher::create([
        'user_id' => $localTeacherUser->id,
        'teacher_code' => 'LOC',
    ]);
    $this->foreignTeacher = Teacher::create([
        'user_id' => $foreignTeacherUser->id,
        'teacher_code' => 'FOR',
    ]);
    $this->localClass = ClassRoom::withoutGlobalScopes()->forceCreate([
        'name' => 'Local Class',
        'school_id' => 41,
    ]);
    $this->foreignClass = ClassRoom::withoutGlobalScopes()->forceCreate([
        'name' => 'Foreign Class',
        'school_id' => 42,
    ]);
    $this->subject = Subject::create([
        'name' => 'Matematika',
        'code' => 'MAT',
    ]);

    foreach ([$this->localTeacher, $this->foreignTeacher] as $teacher) {
        TeacherCodeSubject::create([
            'teacher_id' => $teacher->id,
            'code' => $teacher->teacher_code,
            'subject_id' => $this->subject->id,
        ]);
    }

    $this->localSchedule = Schedule::withoutGlobalScopes()->forceCreate([
        'teacher_id' => $this->localTeacher->id,
        'class_id' => $this->localClass->id,
        'subject_id' => $this->subject->id,
        'school_id' => 41,
        'day' => 'Senin',
        'start_time' => '08:00',
        'end_time' => '09:00',
        'is_active' => true,
    ]);
    $this->foreignSchedule = Schedule::withoutGlobalScopes()->forceCreate([
        'teacher_id' => $this->foreignTeacher->id,
        'class_id' => $this->foreignClass->id,
        'subject_id' => $this->subject->id,
        'school_id' => 42,
        'day' => 'Senin',
        'start_time' => '10:00',
        'end_time' => '11:00',
        'is_active' => true,
    ]);

    $this->localSession = ClassSession::withoutGlobalScopes()->forceCreate([
        'schedule_id' => $this->localSchedule->id,
        'teacher_id' => $this->localTeacher->id,
        'session_date' => now()->toDateString(),
        'start_time' => '08:00',
        'end_time' => '09:00',
        'material' => 'Local session material',
        'notes' => 'Local session notes',
        'status' => 'completed',
    ]);
    $this->foreignSession = ClassSession::withoutGlobalScopes()->forceCreate([
        'schedule_id' => $this->foreignSchedule->id,
        'teacher_id' => $this->foreignTeacher->id,
        'session_date' => now()->toDateString(),
        'start_time' => '10:00',
        'end_time' => '11:00',
        'material' => 'Foreign session secret',
        'notes' => 'Foreign session notes',
        'status' => 'completed',
    ]);

    DB::table('student_classes')->insert([
        'user_id' => $this->student->id,
        'class_id' => $this->localClass->id,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
});

it('keeps session monitoring and all session exports within the current school', function () {
    $this->actingAs($this->admin);

    expect(ClassSession::query()->pluck('id')->all())->toBe([$this->localSession->id]);

    $this->get('/admin/monitoring/data?day=all')
        ->assertOk()
        ->assertJsonFragment(['material' => 'Local session material'])
        ->assertJsonMissing(['material' => 'Foreign session secret']);

    $monitoringExport = $this->post('/admin/export', [
        'type' => 'monitoring',
        'format' => 'csv',
    ])->streamedContent();
    expect($monitoringExport)
        ->toContain('Local session material')
        ->not->toContain('Foreign session secret');

    $attendanceExport = $this->post('/admin/export', [
        'type' => 'absensi',
        'format' => 'csv',
    ])->streamedContent();
    expect($attendanceExport)
        ->toContain('Local session material')
        ->not->toContain('Foreign session secret');

    $directExport = $this->get('/admin/absensi/export')->streamedContent();
    expect($directExport)
        ->toContain('Local session material')
        ->not->toContain('Foreign session secret');
});

it('rejects foreign classes and teachers in student and schedule writes', function () {
    $this->actingAs($this->admin);

    $this->post(route('admin.siswa.store'), [
        'name' => 'Valid Local Student',
        'email' => 'valid-local-student@example.test',
        'password' => 'password123',
        'class_id' => $this->localClass->id,
    ])->assertRedirect(route('admin.siswa', absolute: false));

    $createdStudent = User::withoutGlobalScopes()
        ->where('email', 'valid-local-student@example.test')
        ->firstOrFail();
    expect($createdStudent->school_id)->toBe(41)
        ->and(DB::table('student_classes')
            ->where('user_id', $createdStudent->id)
            ->value('class_id'))->toBe($this->localClass->id);

    $this->post(route('admin.jadwal.store'), [
        'teacher_id' => $this->localTeacher->id,
        'subject_id' => $this->subject->id,
        'class_id' => $this->localClass->id,
        'day' => 'Kamis',
        'start_time' => '13:00',
        'end_time' => '14:00',
    ])->assertRedirect(route('admin.jadwal', absolute: false));

    $this->post(route('admin.siswa.store'), [
        'name' => 'New Student',
        'email' => 'new-student@example.test',
        'password' => 'password123',
        'class_id' => $this->foreignClass->id,
    ])->assertSessionHasErrors('class_id');

    $this->put(route('admin.siswa.update', $this->student), [
        'name' => 'Changed Student',
        'email' => $this->student->email,
        'class_id' => $this->foreignClass->id,
    ])->assertSessionHasErrors('class_id');

    expect($this->student->fresh()->name)->toBe('Local Student')
        ->and(DB::table('student_classes')->where('user_id', $this->student->id)->value('class_id'))
        ->toBe($this->localClass->id);

    $schedulePayload = [
        'teacher_id' => $this->localTeacher->id,
        'subject_id' => $this->subject->id,
        'class_id' => $this->foreignClass->id,
        'day' => 'Jumat',
        'start_time' => '13:00',
        'end_time' => '14:00',
    ];

    $this->post(route('admin.jadwal.store'), $schedulePayload)
        ->assertSessionHasErrors('class_id');

    $schedulePayload['class_id'] = $this->localClass->id;
    $schedulePayload['teacher_id'] = $this->foreignTeacher->id;
    $this->post(route('admin.jadwal.store'), $schedulePayload)
        ->assertSessionHasErrors('teacher_id');

    $this->put(route('admin.jadwal.update', $this->localSchedule), [
        ...$schedulePayload,
        'teacher_id' => $this->foreignTeacher->id,
        'class_id' => $this->foreignClass->id,
    ])->assertSessionHasErrors(['class_id', 'teacher_id']);

    expect(Schedule::withoutGlobalScopes()->count())->toBe(3);
    expect($this->localSchedule->fresh()->teacher_id)->toBe($this->localTeacher->id)
        ->and($this->localSchedule->fresh()->class_id)->toBe($this->localClass->id);
});

it('preserves cross-school session and schedule access for superadmins', function () {
    $superAdmin = User::factory()->create(['role' => 'superadmin']);
    $this->actingAs($superAdmin);

    expect(ClassSession::query()->count())->toBe(2);

    $this->post(route('admin.jadwal.store'), [
        'teacher_id' => $this->foreignTeacher->id,
        'subject_id' => $this->subject->id,
        'class_id' => $this->foreignClass->id,
        'day' => 'Jumat',
        'start_time' => '13:00',
        'end_time' => '14:00',
    ])->assertRedirect(route('admin.jadwal', absolute: false));

    expect(Schedule::withoutGlobalScopes()
        ->where('teacher_id', $this->foreignTeacher->id)
        ->where('class_id', $this->foreignClass->id)
        ->count())->toBe(2);
});
