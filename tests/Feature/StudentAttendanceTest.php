<?php

use App\Models\Attendance;
use App\Models\ClassRoom;
use App\Models\ClassSession;
use App\Models\Schedule;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Support\Facades\URL;

beforeEach(function () {
    $this->student = User::factory()->create(['role' => 'siswa']);
    $teacherUser = User::factory()->create(['role' => 'guru']);
    $teacher = Teacher::create([
        'user_id' => $teacherUser->id,
        'teacher_code' => 'T-001',
    ]);
    $subject = Subject::create(['name' => 'Matematika']);
    $classRoom = ClassRoom::create([
        'name' => 'X-A',
        'qr_token' => 'class-qr-token',
    ]);
    $classRoom->students()->attach($this->student->id);

    $schedule = Schedule::create([
        'teacher_id' => $teacher->id,
        'class_id' => $classRoom->id,
        'subject_id' => $subject->id,
        'day' => 'Senin',
        'start_time' => '08:00:00',
        'end_time' => '09:00:00',
        'is_active' => true,
    ]);

    $this->classSession = ClassSession::create([
        'schedule_id' => $schedule->id,
        'teacher_id' => $teacher->id,
        'session_date' => now()->toDateString(),
        'start_time' => '08:00:00',
        'expires_at' => now()->addHour(),
        'status' => 'ongoing',
    ]);
});

it('rejects attendance submissions with an invalid session signature', function () {
    $signedUrl = URL::temporarySignedRoute(
        'student.attendance.store',
        $this->classSession->expires_at,
        ['classSession' => $this->classSession]
    );
    $invalidUrl = preg_replace('/signature=[^&]+/', 'signature=invalid', $signedUrl);

    $response = $this->actingAs($this->student)->post($invalidUrl);
    $response->assertForbidden();

    expect(Attendance::count())->toBe(0);
});

it('does not overwrite an existing attendance status or timestamp on resubmission', function () {
    $originalTime = now()->subMinutes(10)->startOfSecond();
    $attendance = Attendance::create([
        'class_session_id' => $this->classSession->id,
        'student_id' => $this->student->id,
        'status' => 'late',
        'attendance_time' => $originalTime,
    ]);

    $signedUrl = URL::temporarySignedRoute(
        'student.attendance.store',
        $this->classSession->expires_at,
        ['classSession' => $this->classSession]
    );

    $this->actingAs($this->student)
        ->post($signedUrl)
        ->assertRedirect();

    $attendance->refresh();

    expect($attendance->status)->toBe('late')
        ->and($attendance->attendance_time->toDateTimeString())
        ->toBe($originalTime->toDateTimeString())
        ->and(Attendance::where('class_session_id', $this->classSession->id)
            ->where('student_id', $this->student->id)
            ->count())
        ->toBe(1);
});

it('records only one attendance when the student submits more than once', function () {
    $signedUrl = URL::temporarySignedRoute(
        'student.attendance.store',
        $this->classSession->expires_at,
        ['classSession' => $this->classSession]
    );

    $this->actingAs($this->student)
        ->post($signedUrl)
        ->assertRedirect()
        ->assertSessionHas('success');

    $firstAttendance = Attendance::where('class_session_id', $this->classSession->id)
        ->where('student_id', $this->student->id)
        ->firstOrFail();
    $firstStatus = $firstAttendance->status;
    $firstTime = $firstAttendance->attendance_time->toDateTimeString();

    $this->post($signedUrl)
        ->assertRedirect()
        ->assertSessionHas('success');

    $attendance = Attendance::where('class_session_id', $this->classSession->id)
        ->where('student_id', $this->student->id)
        ->get();

    expect($attendance)->toHaveCount(1)
        ->and($attendance->first()->status)->toBe($firstStatus)
        ->and($attendance->first()->attendance_time->toDateTimeString())->toBe($firstTime);
});
