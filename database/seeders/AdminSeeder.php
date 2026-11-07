<?php

namespace Database\Seeders;

use App\Models\Teacher;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@sman.sch.id'],
            [
                'name' => 'Admin Utama',
                'password' => bcrypt('admin12345'),
                'role' => 'admin',
            ]
        );

        $studentUser = User::updateOrCreate(
            ['email' => 'siswa@sman.sch.id'],
            [
                'name' => 'Siswa Example',
                'nis' => '12345678',
                'password' => bcrypt('siswa12345'),
                'role' => 'siswa',
            ]
        );

        Student::updateOrCreate(
            ['user_id' => $studentUser->id],
            ['nis' => '12345678']
        );

        $teacherUser = User::updateOrCreate(
            ['email' => 'guru@sman.sch.id'],
            [
                'name' => 'Guru Pengajar Utama',
                'password' => bcrypt('guru12345'),
                'role' => 'guru',
            ]
        );

        $teacher = Teacher::updateOrCreate(
            ['user_id' => $teacherUser->id],
            ['teacher_code' => 'GR']
        );

        $teacher->codeSubjects()->delete();
        $teacher->update(['subject_id' => null]);
    }
}
