<?php

use App\Models\ClassRoom;
use App\Models\Schedule;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeacherCodeSubject;
use App\Models\User;

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => 'admin']);

    $teacherUser = User::factory()->create(['role' => 'guru']);
    $this->teacher = Teacher::create([
        'user_id' => $teacherUser->id,
        'teacher_code' => 'T-001',
    ]);

    $secondTeacherUser = User::factory()->create(['role' => 'guru']);
    $this->secondTeacher = Teacher::create([
        'user_id' => $secondTeacherUser->id,
        'teacher_code' => 'T-002',
    ]);

    $this->subject = Subject::create(['name' => 'Matematika']);
    TeacherCodeSubject::create([
        'teacher_id' => $this->teacher->id,
        'code' => 'MATH-001',
        'subject_id' => $this->subject->id,
    ]);
    TeacherCodeSubject::create([
        'teacher_id' => $this->secondTeacher->id,
        'code' => 'MATH-002',
        'subject_id' => $this->subject->id,
    ]);

    $this->class = ClassRoom::create(['name' => 'X-A']);
    $this->secondClass = ClassRoom::create(['name' => 'X-B']);
});

function createScheduleForOverlapTest(Teacher $teacher, ClassRoom $class, string $start, string $end): Schedule
{
    return Schedule::create([
        'teacher_id' => $teacher->id,
        'class_id' => $class->id,
        'subject_id' => Subject::firstOrFail()->id,
        'day' => 'Senin',
        'start_time' => $start,
        'end_time' => $end,
        'is_active' => true,
    ]);
}

function schedulePayloadForOverlapTest(Teacher $teacher, ClassRoom $class, string $start, string $end): array
{
    return [
        'teacher_id' => $teacher->id,
        'subject_id' => Subject::firstOrFail()->id,
        'class_id' => $class->id,
        'day' => 'Senin',
        'start_time' => $start,
        'end_time' => $end,
    ];
}

it('rejects overlapping schedules for the same teacher on the same day', function () {
    createScheduleForOverlapTest($this->teacher, $this->class, '08:00', '09:00');

    $this->actingAs($this->admin)
        ->post(route('admin.jadwal.store'), schedulePayloadForOverlapTest(
            $this->teacher,
            $this->secondClass,
            '08:30',
            '09:30'
        ))
        ->assertSessionHasErrors('start_time');

    expect(Schedule::count())->toBe(1);
});

it('rejects overlapping schedules for the same class even with a different teacher', function () {
    createScheduleForOverlapTest($this->teacher, $this->class, '08:00', '09:00');

    $this->actingAs($this->admin)
        ->post(route('admin.jadwal.store'), schedulePayloadForOverlapTest(
            $this->secondTeacher,
            $this->class,
            '08:30',
            '09:30'
        ))
        ->assertSessionHasErrors('start_time');

    expect(Schedule::count())->toBe(1);
});

it('allows adjacent schedule times and excludes the edited schedule from overlap checks', function () {
    $schedule = createScheduleForOverlapTest($this->teacher, $this->class, '08:00', '09:00');

    $this->actingAs($this->admin)
        ->post(route('admin.jadwal.store'), schedulePayloadForOverlapTest(
            $this->teacher,
            $this->secondClass,
            '09:00',
            '10:00'
        ))
        ->assertRedirect(route('admin.jadwal'));

    $this->actingAs($this->admin)
        ->put(route('admin.jadwal.update', $schedule), schedulePayloadForOverlapTest(
            $this->teacher,
            $this->class,
            '08:00',
            '09:00'
        ))
        ->assertRedirect(route('admin.jadwal'));

    expect(Schedule::count())->toBe(2);
});

it('rejects updates that overlap another schedule for the same teacher', function () {
    createScheduleForOverlapTest($this->teacher, $this->class, '08:00', '09:00');
    $scheduleToUpdate = createScheduleForOverlapTest(
        $this->secondTeacher,
        $this->secondClass,
        '10:00',
        '11:00'
    );

    $this->actingAs($this->admin)
        ->put(route('admin.jadwal.update', $scheduleToUpdate), schedulePayloadForOverlapTest(
            $this->teacher,
            $this->secondClass,
            '08:30',
            '09:30'
        ))
        ->assertSessionHasErrors('start_time');

    expect(substr($scheduleToUpdate->fresh()->start_time, 0, 5))->toBe('10:00');
});
