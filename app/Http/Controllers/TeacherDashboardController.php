<?php

namespace App\Http\Controllers;

use App\Models\Schedule;
use App\Models\ClassSession;
use Illuminate\Support\Facades\Auth;

class TeacherDashboardController extends Controller
{
    /**
     * Teacher Dashboard
     */
    public function index()
    {
        $user = Auth::user();

        if ($user->role !== 'guru') {
            abort(403);
        }

        $teacher = $user->teacher;

        if (!$teacher) {
            abort(403, 'Data guru tidak ditemukan.');
        }

        // Mapping hari ini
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

        // Jadwal hari ini untuk guru
        $todaysSchedules = Schedule::with([
            'classRoom',
            'subject'
        ])
        ->where('teacher_id', $teacher->id)
        ->where('is_active', true)
        ->where(function ($query) use ($todayIndo) {
            $query->where('day', $todayIndo)
                  ->orWhere('day', now()->format('l'));
        })
        ->orderBy('start_time')
        ->get();

        // Semua jadwal milik guru
        $schedules = Schedule::with([
            'classRoom',
            'subject'
        ])
        ->where('teacher_id', $teacher->id)
        ->where('is_active', true)
        ->orderBy('start_time')
        ->get();

        // Session yang sedang berlangsung
        $currentSession = ClassSession::with([
            'schedule.classRoom',
            'schedule.subject',
            'teacher',
            'attendances'
        ])
        ->where('teacher_id', $teacher->id)
        ->whereDate('session_date', now()->toDateString())
        ->where('status', 'ongoing')
        ->where('expires_at', '>', now())
        ->latest('created_at')
        ->first();

        // Sesi-sesi terbaru milik guru
        $recentSessions = ClassSession::with([
            'schedule.classRoom',
            'schedule.subject',
            'attendances'
        ])
        ->where('teacher_id', $teacher->id)
        ->latest('created_at')
        ->take(5)
        ->get();

        // Statistik Real dari Database
        $totalSessionsCount = ClassSession::where('teacher_id', $teacher->id)->count();
        $completedSessionsCount = ClassSession::where('teacher_id', $teacher->id)
            ->whereIn('status', ['completed', 'finished'])
            ->count();
        $completionPercentage = ($totalSessionsCount > 0)
            ? round(($completedSessionsCount / $totalSessionsCount) * 100)
            : 0;

        $totalStudentsCount = \App\Models\User::whereHas('classes.schedules', function ($q) use ($teacher) {
            $q->where('teacher_id', $teacher->id)->where('is_active', true);
        })->count();

        $upcomingClassesCount = $todaysSchedules->count();

        return view('teacher.dashboard', compact(
            'teacher',
            'schedules',
            'todaysSchedules',
            'currentSession',
            'recentSessions',
            'totalSessionsCount',
            'completedSessionsCount',
            'completionPercentage',
            'totalStudentsCount',
            'upcomingClassesCount'
        ));
    }


    /**
     * Current Session
     */
    public function current()
    {
        $user = Auth::user();

        if ($user->role !== 'guru') {
            abort(403);
        }

        $teacher = $user->teacher;

        if (!$teacher) {
            abort(403, 'Data guru tidak ditemukan.');
        }

        $classSession = ClassSession::with([
            'schedule.classRoom.students',
            'schedule.subject',
            'teacher',
            'attendances'
        ])
        ->where('teacher_id', $teacher->id)
        ->whereDate('session_date', now()->toDateString())
        ->where('status', 'ongoing')
        ->where('expires_at', '>', now())
        ->latest('created_at')
        ->first();

        if (!$classSession) {
            return redirect()
                ->route('teacher.dashboard')
                ->with('error', 'Tidak ada session yang sedang berlangsung.');
        }

        $students = $classSession
            ->schedule
            ->classRoom
            ->students;

        return view('teacher.current-session', compact(
            'classSession',
            'students'
        ));
    }


    /**
     * My Sessions
     */
    public function sessions()
    {
        $user = Auth::user();

        if ($user->role !== 'guru') {
            abort(403);
        }

        $teacher = $user->teacher;

        if (!$teacher) {
            abort(403, 'Data guru tidak ditemukan.');
        }

        $sessions = ClassSession::with([
            'schedule.classRoom',
            'schedule.subject',
            'attendances'
        ])
        ->where('teacher_id', $teacher->id)
        ->latest('session_date')
        ->latest('start_time')
        ->get();

        return view('teacher.sessions', compact('sessions'));
    }

    /**
     * Attendance Summary & Records for Teacher
     */
    public function attendance()
    {
        $user = Auth::user();

        if ($user->role !== 'guru') {
            abort(403);
        }

        $teacher = $user->teacher;

        if (!$teacher) {
            abort(403, 'Data guru tidak ditemukan.');
        }

        $sessions = ClassSession::with([
            'schedule.classRoom',
            'schedule.subject',
            'attendances'
        ])
        ->where('teacher_id', $teacher->id)
        ->latest('session_date')
        ->latest('start_time')
        ->get();

        // 1. Total Masuk Mengajar (Sesi yang telah dibuka/diajar)
        $totalMasukMengajar = $sessions->count();

        // 2. Total Terlambat Melebihi Toleransi (15 Menit)
        $totalTerlambatToleransi = 0;

        foreach ($sessions as $session) {
            if ($session->schedule && $session->start_time) {
                $sessionDateStr = \Carbon\Carbon::parse($session->session_date)->toDateString();
                $actualStartTime = \Carbon\Carbon::parse($sessionDateStr . ' ' . \Carbon\Carbon::parse($session->start_time)->format('H:i:s'));
                $schedStartWithTolerance = \Carbon\Carbon::parse($sessionDateStr . ' ' . $session->schedule->start_time)->addMinutes(15);

                if ($actualStartTime->greaterThan($schedStartWithTolerance)) {
                    $session->is_late = true;
                    $totalTerlambatToleransi++;
                } else {
                    $session->is_late = false;
                }
            } else {
                $session->is_late = false;
            }
        }

        // 3. Total Tidak Masuk Sama Sekali (Jadwal mengajar lampau tanpa sesi)
        // Hitung total jadwal unik yang seharusnya berjalan hingga hari ini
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

        $totalSchedulesToday = \App\Models\Schedule::where('teacher_id', $teacher->id)
            ->where('is_active', true)
            ->where(function ($q) use ($todayIndo) {
                $q->where('day', $todayIndo)->orWhere('day', now()->format('l'));
            })
            ->count();

        // Jika hari ini ada jadwal tapi belum dibuka sama sekali setelah jam selesai, kita hitung sebagai terlewat
        $missedTodayCount = 0;
        $todaysSchedules = \App\Models\Schedule::where('teacher_id', $teacher->id)
            ->where('is_active', true)
            ->where(function ($q) use ($todayIndo) {
                $q->where('day', $todayIndo)->orWhere('day', now()->format('l'));
            })
            ->get();

        foreach ($todaysSchedules as $sched) {
            $schedEndTime = \Carbon\Carbon::parse(now()->toDateString() . ' ' . $sched->end_time);
            if (now()->greaterThan($schedEndTime)) {
                $opened = $sessions->first(function ($s) use ($sched) {
                    return $s->schedule_id == $sched->id && \Carbon\Carbon::parse($s->session_date)->toDateString() == now()->toDateString();
                });

                if (!$opened) {
                    $missedTodayCount++;
                }
            }
        }

        $totalTidakMasuk = $missedTodayCount;

        $presentStudentCount = \App\Models\Attendance::whereHas('classSession', function ($q) use ($teacher) {
            $q->where('teacher_id', $teacher->id);
        })->whereIn('status', ['hadir', 'present'])->count();

        return view('teacher.attendance', compact(
            'sessions',
            'totalMasukMengajar',
            'totalTerlambatToleransi',
            'totalTidakMasuk',
            'presentStudentCount'
        ));
    }

    /**
     * Teacher Schedule
     */
    public function schedule()
    {
        $user = Auth::user();
        $teacher = $user?->teacher;

        $schedules = Schedule::with(['classRoom', 'subject'])
            ->where('teacher_id', $teacher?->id)
            ->where('is_active', true)
            ->orderBy('start_time')
            ->get();

        return view('teacher.schedule', compact('schedules'));
    }
}