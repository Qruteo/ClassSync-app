<?php

namespace App\Http\Controllers;

use App\Models\Schedule;
use App\Models\ClassSession;
use Illuminate\Http\Request;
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

        // Sesi-sesi terbaru milik guru
        $recentSessions = ClassSession::with([
            'schedule.classRoom.students',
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
    public function sessions(Request $request)
    {
        $user = Auth::user();

        if ($user->role !== 'guru') {
            abort(403);
        }

        $teacher = $user->teacher;

        if (!$teacher) {
            abort(403, 'Data guru tidak ditemukan.');
        }

        $filters = $this->validatedSessionFilters($request);
        $sessions = $this->applySessionFilters(
            ClassSession::with([
                'schedule.classRoom.students',
                'schedule.subject',
                'attendances'
            ])->where('teacher_id', $teacher->id),
            $filters
        )
            ->latest('session_date')
            ->latest('start_time')
            ->get();

        $missedSchedules = $this->missedSchedules($teacher->id, $filters);
        [$classes, $subjects] = $this->sessionFilterOptions($teacher->id);

        return view('teacher.sessions', compact(
            'sessions',
            'missedSchedules',
            'classes',
            'subjects',
            'filters'
        ));
    }

    /**
     * Attendance Summary & Records for Teacher
     */
    public function attendance(Request $request)
    {
        $user = Auth::user();

        if ($user->role !== 'guru') {
            abort(403);
        }

        $teacher = $user->teacher;

        if (!$teacher) {
            abort(403, 'Data guru tidak ditemukan.');
        }

        $filters = $this->validatedSessionFilters($request);
        $allSessions = ClassSession::with([
            'schedule.classRoom.students',
            'schedule.subject',
            'attendances'
        ])
        ->where('teacher_id', $teacher->id)
        ->latest('session_date')
        ->latest('start_time')
        ->get();

        $sessions = $this->applySessionFilters(
            ClassSession::with([
                'schedule.classRoom.students',
                'schedule.subject',
                'attendances',
            ])->where('teacher_id', $teacher->id),
            $filters
        )
            ->latest('session_date')
            ->latest('start_time')
            ->get();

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

        $missedSchedules = $this->missedSchedules($teacher->id, $filters);

        $totalTidakMasuk = $missedSchedules->count();

        $totalScheduled = $totalMasukMengajar + $totalTidakMasuk;
        $attendancePercentage = $totalScheduled > 0
            ? round(($totalMasukMengajar / $totalScheduled) * 100, 1)
            : 0;
        $punctualSessions = $totalMasukMengajar - $totalTerlambatToleransi;
        $punctualityPercentage = $totalMasukMengajar > 0
            ? round(($punctualSessions / $totalMasukMengajar) * 100, 1)
            : 0;
        $studentAttendanceTotals = $sessions->reduce(function ($carry, $session) {
            $carry['total'] += $session->schedule?->classRoom?->students?->count() ?? 0;
            $carry['present'] += $session->attendances
                ->whereIn('status', ['hadir', 'present', 'terlambat', 'late'])
                ->count();

            return $carry;
        }, ['total' => 0, 'present' => 0]);
        $studentAttendancePercentage = $studentAttendanceTotals['total'] > 0
            ? round(($studentAttendanceTotals['present'] / $studentAttendanceTotals['total']) * 100, 1)
            : 0;

        [$classes, $subjects] = $this->sessionFilterOptions($teacher->id);

        return view('teacher.attendance', compact(
            'sessions',
            'allSessions',
            'classes',
            'subjects',
            'filters',
            'totalMasukMengajar',
            'totalTerlambatToleransi',
            'totalTidakMasuk',
            'totalScheduled',
            'missedSchedules',
            'attendancePercentage',
            'punctualityPercentage',
            'studentAttendancePercentage',
            'studentAttendanceTotals',
        ));
    }

    private function missedSchedules(int $teacherId, array $filters)
    {
        $dayMap = [
            'Sunday' => 'Minggu',
            'Monday' => 'Senin',
            'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday' => 'Kamis',
            'Friday' => 'Jumat',
            'Saturday' => 'Sabtu',
        ];
        $today = now()->startOfDay();
        $fromDate = !empty($filters['date_from'])
            ? \Carbon\Carbon::parse($filters['date_from'])->startOfDay()
            : null;
        $toDate = !empty($filters['date_to'])
            ? \Carbon\Carbon::parse($filters['date_to'])->endOfDay()
            : $today->copy()->endOfDay();

        if ($toDate->greaterThan($today->copy()->endOfDay())) {
            $toDate = $today->copy()->endOfDay();
        }

        $schedules = Schedule::with(['classRoom', 'subject'])
            ->where('teacher_id', $teacherId)
            ->when(!empty($filters['class_id']), function ($query) use ($filters) {
                $query->where('class_id', $filters['class_id']);
            })
            ->when(!empty($filters['subject_id']), function ($query) use ($filters) {
                $query->where('subject_id', $filters['subject_id']);
            })
            ->when(!empty($filters['search']), function ($query) use ($filters) {
                $search = '%' . $filters['search'] . '%';
                $query->where(function ($query) use ($search) {
                    $query->whereHas('classRoom', function ($query) use ($search) {
                        $query->where('name', 'like', $search)
                            ->orWhere('room', 'like', $search);
                    })->orWhereHas('subject', function ($query) use ($search) {
                        $query->where('name', 'like', $search);
                    });
                });
            })
            ->get();

        $sessions = ClassSession::where('teacher_id', $teacherId)
            ->whereDate('session_date', '<=', $toDate->toDateString())
            ->get(['schedule_id', 'session_date'])
            ->mapWithKeys(function ($session) {
                return [$session->schedule_id . '|' . $session->session_date->toDateString() => true];
            });

        $missed = collect();
        foreach ($schedules as $schedule) {
            $scheduleDay = $schedule->day;
            $scheduleStart = $schedule->created_at
                ? $schedule->created_at->copy()->startOfDay()
                : $fromDate?->copy() ?? $today->copy()->subYear();
            $periodStart = $fromDate && $fromDate->greaterThan($scheduleStart)
                ? $fromDate->copy()
                : $scheduleStart;

            for ($date = $periodStart->copy(); $date->lte($toDate); $date->addDay()) {
                $englishDay = $date->format('l');
                $indonesianDay = $dayMap[$englishDay] ?? $englishDay;
                if ($scheduleDay !== $englishDay && $scheduleDay !== $indonesianDay) {
                    continue;
                }

                $endAt = \Carbon\Carbon::parse($date->toDateString() . ' ' . $schedule->end_time);
                $key = $schedule->id . '|' . $date->toDateString();
                if ($endAt->greaterThan(now()) || $sessions->has($key)) {
                    continue;
                }

                $missedSchedule = clone $schedule;
                $missedSchedule->missed_date = $date->copy();
                $missed->push($missedSchedule);
            }
        }

        return $missed->sortByDesc(fn ($schedule) => $schedule->missed_date)->values();
    }

    private function validatedSessionFilters(Request $request): array
    {
        return $request->validate([
            'search' => 'nullable|string|max:100',
            'class_id' => 'nullable|integer',
            'subject_id' => 'nullable|integer',
            'status' => 'nullable|in:ongoing,completed',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
        ]);
    }

    private function applySessionFilters($query, array $filters)
    {
        return $query
            ->when(!empty($filters['search']), function ($query) use ($filters) {
                $search = '%' . $filters['search'] . '%';

                $query->where(function ($query) use ($search) {
                    $query->where('session_date', 'like', $search)
                        ->orWhereHas('schedule.classRoom', function ($query) use ($search) {
                            $query->where('name', 'like', $search)
                                ->orWhere('room', 'like', $search);
                        })
                        ->orWhereHas('schedule.subject', function ($query) use ($search) {
                            $query->where('name', 'like', $search);
                        });
                });
            })
            ->when(!empty($filters['class_id']), function ($query) use ($filters) {
                $query->whereHas('schedule', function ($query) use ($filters) {
                    $query->where('class_id', $filters['class_id']);
                });
            })
            ->when(!empty($filters['subject_id']), function ($query) use ($filters) {
                $query->whereHas('schedule', function ($query) use ($filters) {
                    $query->where('subject_id', $filters['subject_id']);
                });
            })
            ->when(!empty($filters['status']), function ($query) use ($filters) {
                $query->where('status', $filters['status']);
            })
            ->when(!empty($filters['date_from']), function ($query) use ($filters) {
                $query->whereDate('session_date', '>=', $filters['date_from']);
            })
            ->when(!empty($filters['date_to']), function ($query) use ($filters) {
                $query->whereDate('session_date', '<=', $filters['date_to']);
            });
    }

    private function sessionFilterOptions(int $teacherId): array
    {
        $schedules = Schedule::with(['classRoom', 'subject'])
            ->where('teacher_id', $teacherId)
            ->get();

        return [
            $schedules->pluck('classRoom')->filter()->unique('id')->sortBy('name')->values(),
            $schedules->pluck('subject')->filter()->unique('id')->sortBy('name')->values(),
        ];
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