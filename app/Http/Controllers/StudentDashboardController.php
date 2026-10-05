<?php

namespace App\Http\Controllers;

use App\Models\ClassSession;
use Illuminate\Support\Facades\Auth;

class StudentDashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        $dayMap = [
            'Sunday' => 'Minggu',
            'Monday' => 'Senin',
            'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday' => 'Kamis',
            'Friday' => 'Jumat',
            'Saturday' => 'Sabtu',
        ];
        $todayIndo = $dayMap[now()->format('l')] ?? now()->format('l');

        // Sesi aktif saat ini
        $sessions = ClassSession::with([
            'schedule.classRoom',
            'schedule.subject',
            'teacher.user',
            'attendances' => function ($query) use ($user) {
                $query->where('student_id', $user->id);
            }
        ])
        ->whereHas('schedule.classRoom.students', function ($query) use ($user) {
            $query->where('users.id', $user->id);
        })
        ->where('status', 'ongoing')
        ->where('expires_at', '>', now())
        ->latest()
        ->get();

        // Kelas siswa saat ini
        $studentClass = $user->classes()->first();

        // Jadwal pelajaran siswa hari ini
        $todaysSchedules = \App\Models\Schedule::with(['subject', 'teacher.user'])
            ->whereHas('classRoom.students', function ($query) use ($user) {
                $query->where('users.id', $user->id);
            })
            ->where(function ($query) use ($todayIndo) {
                $query->where('day', $todayIndo)
                      ->orWhere('day', now()->format('l'));
            })
            ->where('is_active', true)
            ->orderBy('start_time')
            ->get();

        // Riwayat presensi siswa
        $recentAttendances = \App\Models\Attendance::with([
            'classSession.schedule.subject',
            'classSession.schedule.classRoom',
            'classSession.teacher.user'
        ])
        ->where('student_id', $user->id)
        ->latest('created_at')
        ->take(10)
        ->get();

        // Statistik Presensi
        $totalHadirCount = \App\Models\Attendance::where('student_id', $user->id)
            ->whereIn('status', ['hadir', 'present'])
            ->count();

        $totalAttendancesCount = \App\Models\Attendance::where('student_id', $user->id)->count();

        return view('student.dashboard', compact(
            'sessions',
            'studentClass',
            'todaysSchedules',
            'recentAttendances',
            'totalHadirCount',
            'totalAttendancesCount'
        ));
    }
}