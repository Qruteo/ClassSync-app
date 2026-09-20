<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Teacher;
use App\Models\Student;
use App\Models\ClassRoom;
use App\Models\Subject;
use App\Models\Schedule;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        // 1. ADMIN ACCOUNT
        User::updateOrCreate(
            ['email' => 'admin@sman.sch.id'],
            [
                'name' => 'Admin Utama',
                'password' => bcrypt('admin12345'),
                'role' => 'admin',
            ]
        );

        // 2. CLASSES (X, XI, XII)
        $classes = [
            'X' => ClassRoom::updateOrCreate(
                ['name' => 'X MIPA A'],
                [
                    'room' => 'Ruang MIPA 1',
                    'qr_token' => 'QR-X-MIPA-A',
                    'latitude' => -6.200000,
                    'longitude' => 106.816666,
                ]
            ),
            'XI' => ClassRoom::updateOrCreate(
                ['name' => 'XI MIPA A'],
                [
                    'room' => 'Ruang MIPA 2',
                    'qr_token' => 'QR-XI-MIPA-A',
                    'latitude' => -6.200000,
                    'longitude' => 106.816666,
                ]
            ),
            'XII' => ClassRoom::updateOrCreate(
                ['name' => 'XII MIPA A'],
                [
                    'room' => 'Ruang MIPA 3',
                    'qr_token' => 'QR-XII-MIPA-A',
                    'latitude' => -6.200000,
                    'longitude' => 106.816666,
                ]
            ),
        ];

        // 3. TEACHERS & SUBJECTS
        $teacherData = [
            [
                'name' => 'Guru Pengajar Utama',
                'email' => 'guru@sman.sch.id',
                'code' => 'GURU001',
                'subject' => 'Matematika'
            ],
            [
                'name' => 'Budi Santoso, S.Pd',
                'email' => 'guru.matematika@sman.sch.id',
                'code' => 'GURU-MTK',
                'subject' => 'Matematika'
            ],
            [
                'name' => 'Dr. Bambang Wijaya',
                'email' => 'guru.fisika@sman.sch.id',
                'code' => 'GURU-FIS',
                'subject' => 'Fisika'
            ],
            [
                'name' => 'Siti Rahma, M.Si',
                'email' => 'guru.kimia@sman.sch.id',
                'code' => 'GURU-KIM',
                'subject' => 'Kimia'
            ],
            [
                'name' => 'Dewi Lestari, S.Si',
                'email' => 'guru.biologi@sman.sch.id',
                'code' => 'GURU-BIO',
                'subject' => 'Biologi'
            ],
            [
                'name' => 'Ahmad Rizky, S.Kom',
                'email' => 'guru.informatika@sman.sch.id',
                'code' => 'GURU-INF',
                'subject' => 'Informatika'
            ],
            [
                'name' => 'Nurlaila, M.Pd',
                'email' => 'guru.bindo@sman.sch.id',
                'code' => 'GURU-IND',
                'subject' => 'Bahasa Indonesia'
            ],
            [
                'name' => 'Johnathan Smith, M.A',
                'email' => 'guru.bing@sman.sch.id',
                'code' => 'GURU-ING',
                'subject' => 'Bahasa Inggris'
            ],
        ];

        $teacherModels = [];
        $subjectModels = [];

        foreach ($teacherData as $t) {
            $user = User::updateOrCreate(
                ['email' => $t['email']],
                [
                    'name' => $t['name'],
                    'password' => bcrypt('guru12345'),
                    'role' => 'guru',
                ]
            );

            $teacher = Teacher::updateOrCreate(
                ['user_id' => $user->id],
                ['teacher_code' => $t['code']]
            );

            $subject = Subject::updateOrCreate(
                ['name' => $t['subject']],
                ['name' => $t['subject']]
            );

            $teacher->update([
                'subject_id' => $subject->id,
            ]);

            $teacherModels[] = $teacher;
            $subjectModels[$t['subject']] = $subject;
        }

        // 4. STUDENTS ACCOUNTS & CLASS ATTACHMENTS
        $studentsData = [
            [
                'name' => 'Siswa Example',
                'email' => 'siswa@sman.sch.id',
                'nis' => '12345678',
                'class' => $classes['XI'],
            ],
            [
                'name' => 'Andi Pratama (Kelas X)',
                'email' => 'siswa.x@sman.sch.id',
                'nis' => '10001',
                'class' => $classes['X'],
            ],
            [
                'name' => 'Budi Wijaya (Kelas XI)',
                'email' => 'siswa.xi@sman.sch.id',
                'nis' => '10002',
                'class' => $classes['XI'],
            ],
            [
                'name' => 'Cici Paramida (Kelas XII)',
                'email' => 'siswa.xii@sman.sch.id',
                'nis' => '10003',
                'class' => $classes['XII'],
            ],
        ];

        foreach ($studentsData as $s) {
            $user = User::updateOrCreate(
                ['email' => $s['email']],
                [
                    'name' => $s['name'],
                    'nis' => $s['nis'],
                    'password' => bcrypt('siswa12345'),
                    'role' => 'siswa',
                ]
            );

            Student::updateOrCreate(
                ['user_id' => $user->id],
                ['nis' => $s['nis']]
            );

            if (!$s['class']->students()->where('users.id', $user->id)->exists()) {
                $s['class']->students()->attach($user->id);
            }
        }

        // 5. SCHEDULES (SENIN - JUMAT, 07:30 - 15:00, 1.5 HOUR SLOTS)
        $days = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];

        $timeSlots = [
            ['start' => '07:30:00', 'end' => '09:00:00'],
            ['start' => '09:00:00', 'end' => '10:30:00'],
            ['start' => '10:30:00', 'end' => '12:00:00'],
            ['start' => '13:30:00', 'end' => '15:00:00'],
        ];

        // Subject rotation per slot
        $subjectRotation = [
            'Matematika',
            'Fisika',
            'Informatika',
            'Bahasa Inggris',
            'Kimia',
            'Biologi',
            'Bahasa Indonesia',
        ];

        $subjectTeacherMap = [];
        foreach ($teacherData as $t) {
            if (!isset($subjectTeacherMap[$t['subject']])) {
                $teacherObj = Teacher::whereHas('user', fn($q) => $q->where('email', $t['email']))->first();
                if ($teacherObj) {
                    $subjectTeacherMap[$t['subject']] = $teacherObj;
                }
            }
        }

        $subjectCount = count($subjectRotation);

        foreach ($days as $dayIndex => $day) {
            foreach ($classes as $classKey => $classObj) {
                foreach ($timeSlots as $slotIndex => $slot) {
                    $index = ($dayIndex * 4 + $slotIndex + ($classKey === 'X' ? 0 : ($classKey === 'XI' ? 2 : 4))) % $subjectCount;
                    $subjectName = $subjectRotation[$index];
                    $subjectObj = $subjectModels[$subjectName];
                    $teacherObj = $subjectTeacherMap[$subjectName] ?? $teacherModels[0];

                    Schedule::updateOrCreate(
                        [
                            'teacher_id' => $teacherObj->id,
                            'class_id' => $classObj->id,
                            'subject_id' => $subjectObj->id,
                            'day' => $day,
                            'start_time' => $slot['start'],
                        ],
                        [
                            'end_time' => $slot['end'],
                        ]
                    );
                }
            }
        }
    }
}