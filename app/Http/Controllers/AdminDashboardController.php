<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

use App\Models\Attendance;
use App\Models\User;
use App\Models\ClassRoom;
use App\Models\Schedule;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\ClassSession;
use Carbon\Carbon;

class AdminDashboardController extends Controller
{
    /**
     * Pastikan user adalah admin.
     */
    private function checkAdmin()
    {
        if (!Auth::check() || strtolower(Auth::user()->role) !== 'admin') {
            abort(403);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | DASHBOARD
    |--------------------------------------------------------------------------
    */

  public function index()
{
    $this->checkAdmin();

    $totalSiswa = User::whereRaw('LOWER(role) = ?', ['siswa'])->count();

    $totalGuru = User::whereRaw('LOWER(role) = ?', ['guru'])->count();

    $totalKelas = ClassRoom::count();

    $totalMataPelajaran = Subject::count();

    return view('auth.admin.dashboard', compact(
        'totalSiswa',
        'totalGuru',
        'totalKelas',
        'totalMataPelajaran'
    ));
}

    /*
    |--------------------------------------------------------------------------
    | SISWA
    |--------------------------------------------------------------------------
    */

    public function siswa()
    {
        $this->checkAdmin();

        $students = User::whereRaw("LOWER(role) = 'siswa'")
            ->with('classes')
            ->latest()
            ->get();

        $classes = ClassRoom::orderBy('name')->get();

        return view(
            'auth.admin.siswa.index',
            compact('students', 'classes')
        );
    }
    public function siswaCreate()
{
    $this->checkAdmin();

    $classes = ClassRoom::orderBy('name')->get();

    return view(
        'auth.admin.siswa.create',
        compact('classes')
    );
}

public function siswaStore(Request $request)
{
    $this->checkAdmin();

    $validated = $request->validate([
        'name' => [
            'required',
            'string',
            'max:255',
        ],

        'email' => [
            'required',
            'email',
            'max:255',
            'unique:users,email',
        ],

        'password' => [
            'required',
            'string',
            'min:6',
        ],

        'class_id' => [
            'nullable',
            'exists:classes,id',
        ],
    ]);

    $student = User::create([
        'name' => $validated['name'],
        'email' => $validated['email'],
        'password' => bcrypt($validated['password']),
        'role' => 'siswa',
    ]);

    if (!empty($validated['class_id'])) {
        $student->classes()->sync([
            $validated['class_id'],
        ]);
    }

    return redirect()
        ->route('admin.siswa')
        ->with('success', 'Siswa berhasil ditambahkan.');
}

public function siswaEdit(User $student)
{
    $this->checkAdmin();

    if (strtolower($student->role) !== 'siswa') {
        abort(404);
    }

    $classes = ClassRoom::orderBy('name')->get();

    $student->load('classes');

    return view(
        'auth.admin.siswa.edit',
        compact('student', 'classes')
    );
}

public function siswaUpdate(Request $request, User $student)
{
    $this->checkAdmin();

    if (strtolower($student->role) !== 'siswa') {
        abort(404);
    }

    $validated = $request->validate([
        'name' => [
            'required',
            'string',
            'max:255',
        ],

        'email' => [
            'required',
            'email',
            'max:255',
            'unique:users,email,' . $student->id,
        ],

        'password' => [
            'nullable',
            'string',
            'min:6',
        ],

        'class_id' => [
            'nullable',
            'exists:classes,id',
        ],
    ]);

    $student->name = $validated['name'];
    $student->email = $validated['email'];

    if (!empty($validated['password'])) {
        $student->password = bcrypt($validated['password']);
    }

    $student->save();

    if (!empty($validated['class_id'])) {
        $student->classes()->sync([
            $validated['class_id'],
        ]);
    } else {
        $student->classes()->detach();
    }

    return redirect()
        ->route('admin.siswa')
        ->with('success', 'Data siswa berhasil diperbarui.');
}

public function siswaDestroy(User $student)
{
    $this->checkAdmin();

    if (strtolower($student->role) !== 'siswa') {
        abort(404);
    }

    $student->classes()->detach();
    $student->delete();

    return redirect()
        ->route('admin.siswa')
        ->with('success', 'Siswa berhasil dihapus.');
}


    /*
    |--------------------------------------------------------------------------
    | GURU
    |--------------------------------------------------------------------------
    */

    public function guru()
    {
        $this->checkAdmin();

        $teachers = User::whereRaw("LOWER(role) = 'guru'")
            ->with('teacher')
            ->latest()
            ->get();

        // Dibutuhkan oleh halaman Data Guru
        $classes = ClassRoom::orderBy('name')->get();

        return view(
            'auth.admin.guru.index',
            compact('teachers', 'classes')
        );
    }

    public function guruCreate()
    {
        $this->checkAdmin();

        $classes = ClassRoom::orderBy('name')->get();

        return view(
            'auth.admin.guru.create',
            compact('classes')
        );
    }

   public function guruStore(Request $request)
{
    $this->checkAdmin();

    $validated = $request->validate([
        'name' => [
            'required',
            'string',
            'max:255',
        ],

        'email' => [
            'required',
            'email',
            'max:255',
            'unique:users,email',
        ],

        'password' => [
            'required',
            'string',
            'min:6',
        ],

        'teacher_code' => [
            'required',
            'string',
            'max:255',
            'unique:teachers,teacher_code',
        ],
    ]);

    $user = User::create([
        'name' => $validated['name'],
        'email' => $validated['email'],
        'password' => bcrypt($validated['password']),
        'role' => 'guru',
    ]);

    Teacher::create([
        'user_id' => $user->id,
        'teacher_code' => $validated['teacher_code'],
    ]);

    return redirect()
        ->route('admin.guru')
        ->with('success', 'Guru berhasil ditambahkan.');
}
    public function guruEdit($teacher)
    {
        $this->checkAdmin();

        $teacher = User::with('teacher')->findOrFail($teacher);

        $classes = ClassRoom::orderBy('name')->get();

        return view(
            'auth.admin.guru.edit',
            compact('teacher', 'classes')
        );
    }

    public function guruUpdate(Request $request, $teacher)
    {
        $this->checkAdmin();

        $user = User::with('teacher')->findOrFail($teacher);
        $teacherRecord = $user->teacher;

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
            ],
            'email' => [
                'required',
                'email',
                'max:255',
                'unique:users,email,' . $user->id,
            ],
            'password' => [
                'nullable',
                'string',
                'min:6',
            ],
            'teacher_code' => [
                'required',
                'string',
                'max:255',
                'unique:teachers,teacher_code,' . ($teacherRecord?->id ?? 'NULL'),
            ],
        ]);

        $user->name = $validated['name'];
        $user->email = $validated['email'];

        if (!empty($validated['password'])) {
            $user->password = bcrypt($validated['password']);
        }

        $user->save();

        if ($teacherRecord) {
            $teacherRecord->update([
                'teacher_code' => $validated['teacher_code'],
            ]);
        } else {
            Teacher::create([
                'user_id' => $user->id,
                'teacher_code' => $validated['teacher_code'],
            ]);
        }

        return redirect()
            ->route('admin.guru')
            ->with('success', 'Data guru berhasil diperbarui.');
    }

    public function guruDestroy($teacher)
    {
        $this->checkAdmin();

        $teacher = User::findOrFail($teacher);

        $teacher->delete();

        return redirect()
            ->route('admin.guru')
            ->with('success', 'Data guru berhasil dihapus.');
    }

    /*
    |--------------------------------------------------------------------------
    | KELAS
    |--------------------------------------------------------------------------
    */

    public function kelas()
    {
        $this->checkAdmin();

        $classes = ClassRoom::withCount('students')
            ->withCount('schedules')
            ->orderBy('name')
            ->get();

        return view(
            'auth.admin.kelas.index',
            compact('classes')
        );
    }

    public function kelasCreate()
    {
        $this->checkAdmin();

        return view('auth.admin.kelas.create');
    }

    public function kelasStore(Request $request)
    {
        $this->checkAdmin();

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                'unique:classes,name',
            ],

            'room' => [
                'nullable',
                'string',
                'max:255',
            ],
        ]);

        ClassRoom::create([
            'name' => $validated['name'],
            'room' => $validated['room'] ?? null,
            'qr_token' => (string) Str::uuid(),
        ]);

        return redirect()
            ->route('admin.kelas')
            ->with('success', 'Kelas berhasil ditambahkan.');
    }

    public function kelasEdit(ClassRoom $classRoom)
    {
        $this->checkAdmin();

        $class = $classRoom;

        return view(
            'auth.admin.kelas.edit',
            compact('class')
        );
    }

    public function kelasUpdate(Request $request, ClassRoom $classRoom)
    {
        $this->checkAdmin();

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                'unique:classes,name,' . $classRoom->id,
            ],

            'room' => [
                'nullable',
                'string',
                'max:255',
            ],
        ]);

        $classRoom->update([
            'name' => $validated['name'],
            'room' => $validated['room'] ?? null,
        ]);

        return redirect()
            ->route('admin.kelas')
            ->with('success', 'Kelas berhasil diperbarui.');
    }

    public function kelasDestroy(ClassRoom $classRoom)
    {
        $this->checkAdmin();

        $classRoom->delete();

        return redirect()
            ->route('admin.kelas')
            ->with('success', 'Kelas berhasil dihapus.');
    }

    /*
    |--------------------------------------------------------------------------
    | SISWA DALAM KELAS
    |--------------------------------------------------------------------------
    */

    public function kelasStudents(ClassRoom $classRoom)
    {
        $this->checkAdmin();

        $students = $classRoom->students()
            ->whereRaw('LOWER(role) = ?', ['siswa'])
            ->orderBy('name')
            ->get();

        return view(
            'auth.admin.kelas.students',
            [
                'classRoom' => $classRoom,
                'students' => $students,
            ]
        );
    }

    public function kelasStudentStore(
        Request $request,
        ClassRoom $classRoom
    ) {
        $this->checkAdmin();

        $validated = $request->validate([
            'student_id' => [
                'required',
                'integer',
                'exists:users,id',
            ],
        ]);

        $student = User::where('id', $validated['student_id'])
            ->whereRaw("LOWER(role) = 'siswa'")
            ->firstOrFail();

        if (!$classRoom->students()->where('users.id', $student->id)->exists()) {
            $classRoom->students()->attach($student->id);
        }

        return redirect()
            ->route('admin.kelas.students', $classRoom)
            ->with('success', 'Siswa berhasil ditambahkan ke kelas.');
    }

    public function kelasStudentDestroy(
        ClassRoom $classRoom,
        User $student
    ) {
        $this->checkAdmin();

        $classRoom->students()->detach($student->id);

        return redirect()
            ->route('admin.kelas.students', $classRoom)
            ->with('success', 'Siswa berhasil dikeluarkan dari kelas.');
    }

    /*
|--------------------------------------------------------------------------
| MATA PELAJARAN
|--------------------------------------------------------------------------
*/

public function mataPelajaran()
{
    $this->checkAdmin();

    $subjects = Subject::orderBy('name')->get();

    return view(
        'auth.admin.mata-pelajaran.index',
        compact('subjects')
    );
}

public function mataPelajaranCreate()
{
    $this->checkAdmin();

    return view('auth.admin.mata-pelajaran.create');
}

public function mataPelajaranStore(Request $request)
{
    $this->checkAdmin();

    $validated = $request->validate([
        'name' => [
            'required',
            'string',
            'max:255',
            'unique:subjects,name',
        ],
    ]);

    Subject::create([
        'name' => $validated['name'],
    ]);

    return redirect()
        ->route('admin.mata-pelajaran')
        ->with('success', 'Mata pelajaran berhasil ditambahkan.');
}

public function mataPelajaranEdit(Subject $subject)
{
    $this->checkAdmin();

    return view(
        'auth.admin.mata-pelajaran.edit',
        compact('subject')
    );
}

public function mataPelajaranUpdate(
    Request $request,
    Subject $subject
) {
    $this->checkAdmin();

    $validated = $request->validate([
        'name' => [
            'required',
            'string',
            'max:255',
            'unique:subjects,name,' . $subject->id,
        ],
    ]);

    $subject->update([
        'name' => $validated['name'],
    ]);

    return redirect()
        ->route('admin.mata-pelajaran')
        ->with('success', 'Mata pelajaran berhasil diperbarui.');
}

public function mataPelajaranDestroy(Subject $subject)
{
    $this->checkAdmin();

    $subject->delete();

    return redirect()
        ->route('admin.mata-pelajaran')
        ->with('success', 'Mata pelajaran berhasil dihapus.');
}

   /*
|--------------------------------------------------------------------------
| JADWAL
|--------------------------------------------------------------------------
*/

public function jadwal()
{
    $this->checkAdmin();

    $schedules = Schedule::with([
        'teacher.user',
        'classRoom',
        'subject',
    ])
        ->orderByRaw("
            CASE day
                WHEN 'Senin' THEN 1
                WHEN 'Selasa' THEN 2
                WHEN 'Rabu' THEN 3
                WHEN 'Kamis' THEN 4
                WHEN 'Jumat' THEN 5
                WHEN 'Sabtu' THEN 6
                WHEN 'Minggu' THEN 7
                ELSE 8
            END
        ")
        ->orderBy('start_time')
        ->get();

    return view(
        'auth.admin.jadwal.index',
        compact('schedules')
    );
}


public function jadwalCreate()
{
    $this->checkAdmin();

    $teachers = Teacher::with('user')
        ->whereHas('user', function ($query) {
            $query->whereRaw("LOWER(role) = 'guru'");
        })
        ->get()
        ->sortBy(function ($teacher) {
            return strtolower($teacher->user->name ?? '');
        });

    $classes = ClassRoom::orderBy('name')->get();

    $subjects = Subject::orderBy('name')->get();

    $days = [
        'Senin',
        'Selasa',
        'Rabu',
        'Kamis',
        'Jumat',
        'Sabtu',
        'Minggu',
    ];

    return view(
        'auth.admin.jadwal.create',
        compact(
            'teachers',
            'classes',
            'subjects',
            'days'
        )
    );
}


public function jadwalStore(Request $request)
{
    $this->checkAdmin();

    $validated = $request->validate([
        'teacher_id' => [
            'required',
            'integer',
            'exists:teachers,id',
        ],

        'class_id' => [
            'required',
            'integer',
            'exists:classes,id',
        ],

        'subject_id' => [
            'required',
            'integer',
            'exists:subjects,id',
        ],

        'day' => [
            'required',
            'string',
            'in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu,Minggu',
        ],

        'start_time' => [
            'required',
            'date_format:H:i',
        ],

        'end_time' => [
            'required',
            'date_format:H:i',
            'after:start_time',
        ],
    ]);

    Schedule::create($validated);

    return redirect()
        ->route('admin.jadwal')
        ->with('success', 'Jadwal berhasil ditambahkan.');
}


public function jadwalEdit(Schedule $schedule)
{
    $this->checkAdmin();

    $schedule->load([
        'teacher.user',
        'classRoom',
        'subject',
    ]);

    $teachers = Teacher::with('user')
        ->whereHas('user', function ($query) {
            $query->whereRaw("LOWER(role) = 'guru'");
        })
        ->get()
        ->sortBy(function ($teacher) {
            return strtolower($teacher->user->name ?? '');
        });

    $classes = ClassRoom::orderBy('name')->get();

    $subjects = Subject::orderBy('name')->get();

    $days = [
        'Senin',
        'Selasa',
        'Rabu',
        'Kamis',
        'Jumat',
        'Sabtu',
        'Minggu',
    ];

    return view(
        'auth.admin.jadwal.edit',
        compact(
            'schedule',
            'teachers',
            'classes',
            'subjects',
            'days'
        )
    );
}


public function jadwalUpdate(
    Request $request,
    Schedule $schedule
) {
    $this->checkAdmin();

    $validated = $request->validate([
        'teacher_id' => [
            'required',
            'integer',
            'exists:teachers,id',
        ],

        'class_id' => [
            'required',
            'integer',
            'exists:classes,id',
        ],

        'subject_id' => [
            'required',
            'integer',
            'exists:subjects,id',
        ],

        'day' => [
            'required',
            'string',
            'in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu,Minggu',
        ],

        'start_time' => [
            'required',
            'date_format:H:i',
        ],

        'end_time' => [
            'required',
            'date_format:H:i',
            'after:start_time',
        ],
    ]);

    $schedule->update($validated);

    return redirect()
        ->route('admin.jadwal')
        ->with('success', 'Jadwal berhasil diperbarui.');
}


public function jadwalDestroy(Schedule $schedule)
{
    $this->checkAdmin();

    $schedule->delete();

    return redirect()
        ->route('admin.jadwal')
        ->with('success', 'Jadwal berhasil dihapus.');
}

    /*
    |--------------------------------------------------------------------------
    | ABSENSI
    |--------------------------------------------------------------------------
    */

    public function absensi()
    {
        $this->checkAdmin();

        $attendances = Attendance::with([
            'student',
            'classSession.schedule',
            'classSession.teacher',
        ])
            ->latest('attendance_time')
            ->get();

        return view(
            'auth.admin.absensi.index',
            compact('attendances')
        );
    }

    public function absensiExport()
{
    $this->checkAdmin();

    $attendances = Attendance::with([
        'user',
        'classSession.schedule.teacher.user',
        'classSession.schedule.classRoom',
        'classSession.schedule.subject',
    ])
    ->orderByDesc('attendance_time')
    ->get();

    $filename = 'rekap-absensi-' . now()->format('Y-m-d-His') . '.csv';

    return response()->streamDownload(function () use ($attendances) {
        $handle = fopen('php://output', 'w');

        // Header CSV
        fputcsv($handle, [
            'No',
            'Nama Siswa',
            'Kelas',
            'Mata Pelajaran',
            'Guru',
            'Hari',
            'Jam Mulai',
            'Jam Selesai',
            'Status',
            'Waktu Absensi',
        ]);

        foreach ($attendances as $index => $attendance) {
            $schedule = $attendance->classSession?->schedule;

            fputcsv($handle, [
                $index + 1,
                $attendance->user?->name ?? '-',
                $schedule?->classRoom?->name ?? '-',
                $schedule?->subject?->name ?? '-',
                $schedule?->teacher?->user?->name ?? '-',
                $schedule?->day ?? '-',
                $schedule?->start_time ?? '-',
                $schedule?->end_time ?? '-',
                $attendance->status ?? '-',
                $attendance->attendance_time ?? '-',
            ]);
        }

        fclose($handle);
    }, $filename, [
        'Content-Type' => 'text/csv; charset=UTF-8',
    ]);
}
    /*
    |--------------------------------------------------------------------------
    | MONITORING KEHADIRAN GURU (REAL-TIME & HISTORICAL)
    |--------------------------------------------------------------------------
    */

    public function monitoring(Request $request)
    {
        $this->checkAdmin();

        $classes = ClassRoom::orderBy('name')->get(['id', 'name', 'room']);
        $days = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

        return view('auth.admin.monitoring.index', compact('classes', 'days'));
    }

    public function monitoringData(Request $request)
    {
        $this->checkAdmin();

        $dayMap = [
            'Sunday' => 'Minggu',
            'Monday' => 'Senin',
            'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday' => 'Kamis',
            'Friday' => 'Jumat',
            'Saturday' => 'Sabtu',
        ];

        $now = now();
        $today = $now->toDateString();
        $todayIndo = $dayMap[$now->format('l')] ?? $now->format('l');

        $filterDay = $request->query('day', 'all');
        $filterClassId = $request->query('class_id', 'all');
        $filterStatus = $request->query('status', 'all');
        $search = trim($request->query('search', ''));

        // 1. Ambil Sesi Mengajar (ClassSession) dengan Eager Loading Efisien
        $sessionsQuery = ClassSession::with([
            'schedule.classRoom',
            'schedule.subject',
            'teacher.user',
            'attendances' => function ($q) {
                $q->select('id', 'class_session_id', 'status');
            },
        ]);

        // Filter Hari untuk sesi
        if ($filterDay === 'today') {
            $sessionsQuery->whereDate('session_date', $today);
        } elseif ($filterDay !== 'all') {
            $sessionsQuery->whereHas('schedule', function ($q) use ($filterDay) {
                $q->where('day', $filterDay);
            });
        }

        // Filter Kelas untuk sesi
        if ($filterClassId !== 'all') {
            $sessionsQuery->whereHas('schedule', function ($q) use ($filterClassId) {
                $q->where('class_id', $filterClassId);
            });
        }

        // Filter Search Guru / Mapel
        if ($search !== '') {
            $sessionsQuery->where(function ($q) use ($search) {
                $q->whereHas('teacher.user', function ($uq) use ($search) {
                    $uq->where('name', 'like', "%{$search}%");
                })->orWhereHas('schedule.subject', function ($sq) use ($search) {
                    $sq->where('name', 'like', "%{$search}%");
                });
            });
        }

        // Ambil sesi terbaru (maksimal 100 untuk menghemat memori VPS 1GB)
        $sessions = $sessionsQuery->orderByDesc('session_date')
            ->orderByDesc('start_time')
            ->limit(100)
            ->get();

        // 2. Ambil Jadwal Hari Ini (Untuk mendeteksi guru yang belum hadir / menunggu / terlambat)
        $includeTodaySchedules = ($filterDay === 'all' || $filterDay === 'today' || $filterDay === $todayIndo);
        $todaySchedules = collect();

        if ($includeTodaySchedules) {
            $schedQuery = Schedule::with([
                'classRoom',
                'subject',
                'teacher.user',
            ])->where(function ($q) use ($todayIndo) {
                $q->where('day', $todayIndo)->orWhere('day', now()->format('l'));
            });

            if ($filterClassId !== 'all') {
                $schedQuery->where('class_id', $filterClassId);
            }

            if ($search !== '') {
                $schedQuery->where(function ($q) use ($search) {
                    $q->whereHas('teacher.user', function ($uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%");
                    })->orWhereHas('subject', function ($sq) use ($search) {
                        $sq->where('name', 'like', "%{$search}%");
                    });
                });
            }

            $todaySchedules = $schedQuery->orderBy('start_time')->get();
        }

        // Mapping ID sesi hari ini
        $todaySessionScheduleIds = $sessions->filter(function ($s) use ($today) {
            return Carbon::parse($s->session_date)->toDateString() === $today;
        })->pluck('schedule_id')->toArray();

        $rows = [];
        $kpi = [
            'total_today' => 0,
            'ongoing' => 0,
            'completed_today' => 0,
            'missed_or_late' => 0,
        ];

        // Format baris dari ClassSession (Realtime ongoing & Historical)
        foreach ($sessions as $session) {
            $sessionDateStr = Carbon::parse($session->session_date)->toDateString();
            $isToday = ($sessionDateStr === $today);

            $sched = $session->schedule;
            $schedStart = $sched ? Carbon::parse($sessionDateStr . ' ' . $sched->start_time) : null;
            $schedEnd = $sched ? Carbon::parse($sessionDateStr . ' ' . $sched->end_time) : null;
            $actualStart = $session->start_time ? Carbon::parse($sessionDateStr . ' ' . Carbon::parse($session->start_time)->format('H:i:s')) : null;
            $isTeaching = $isToday && $schedEnd
                ? $now->lessThanOrEqualTo($schedEnd)
                : $session->status === 'ongoing';

            $isLate = false;
            if ($schedStart && $actualStart) {
                $schedStartWithTolerance = $schedStart->copy()->addMinutes(15);
                if ($actualStart->greaterThan($schedStartWithTolerance)) {
                    $isLate = true;
                }
            }

            // Hitung status badge
            $statusKey = 'completed';
            $statusLabel = 'Sudah Selesai • Tepat Waktu';
            $statusBadgeClass = 'bg-blue-50 text-blue-700 border-blue-200';
            $isLive = false;

            if ($isTeaching) {
                $statusKey = 'ongoing';
                $statusLabel = $isLate ? 'Sedang Mengajar • Terlambat' : 'Sedang Mengajar • Tepat Waktu';
                $statusBadgeClass = $isLate 
                    ? 'bg-amber-50 text-amber-700 border-amber-200' 
                    : 'bg-emerald-50 text-emerald-700 border-emerald-200';
                $isLive = true;

                if ($isToday) {
                    $kpi['ongoing']++;
                }
            } else {
                if ($isLate) {
                    $statusKey = 'late';
                    $statusLabel = 'Sudah Selesai • Terlambat';
                    $statusBadgeClass = 'bg-amber-50 text-amber-700 border-amber-200';
                }

                if ($isToday) {
                    $kpi['completed_today']++;
                }
            }

            if ($isToday && $isLate) {
                $kpi['missed_or_late']++;
            }

            // Rekap kehadiran siswa
            $presentCount = $session->attendances->whereIn('status', ['hadir', 'present'])->count();
            $totalAttended = $session->attendances->count();

            // Hitung durasi mengajar jika selesai / berjalan
            $durationMinutes = 0;
            if ($session->start_time && $actualStart) {
                $endTimeCalc = $session->end_time ? Carbon::parse($sessionDateStr . ' ' . Carbon::parse($session->end_time)->format('H:i:s')) : now();
                $durationMinutes = max(0, $actualStart->diffInMinutes($endTimeCalc));
            }

            $rows[] = [
                'id' => 'session_' . $session->id,
                'session_id' => $session->id,
                'type' => $isToday ? 'realtime' : 'historical',
                'is_today' => $isToday,
                'is_live' => $isLive,
                'date' => $sessionDateStr,
                'date_formatted' => Carbon::parse($session->session_date)->format('d/m/Y'),
                'day' => $dayMap[Carbon::parse($session->session_date)->format('l')] ?? Carbon::parse($session->session_date)->format('l'),
                'teacher_name' => $session->teacher?->user?->name ?? 'Guru',
                'teacher_code' => $session->teacher?->teacher_code ?? '-',
                'class_name' => $sched?->classRoom?->name ?? 'Kelas',
                'class_room' => $sched?->classRoom?->room ?? '-',
                'subject_name' => $sched?->subject?->name ?? 'Mata Pelajaran',
                'schedule_time' => $sched ? Carbon::parse($sched->start_time)->format('H:i') . ' - ' . Carbon::parse($sched->end_time)->format('H:i') : '-',
                'actual_start' => $session->start_time ? Carbon::parse($session->start_time)->format('H:i:s') : '-',
                'actual_end' => $session->end_time
                    ? Carbon::parse($session->end_time)->format('H:i:s')
                    : ($isLive ? 'Sedang Berlangsung' : 'Belum Submit'),
                'duration_text' => $durationMinutes > 0 ? $durationMinutes . ' mnt' : '-',
                'is_late' => $isLate,
                'status_key' => $statusKey,
                'status_label' => $statusLabel,
                'status_badge_class' => $statusBadgeClass,
                'student_attendance' => $totalAttended > 0 ? "{$presentCount} Hadir ({$totalAttended} siswa)" : 'Belum tercatat',
                'material' => $session->material ?? '-',
                'notes' => $session->notes ?? '-',
            ];
        }

        // Format baris dari Jadwal Hari Ini yang BELUM dibuka / BELUM absen
        if ($includeTodaySchedules) {
            $kpi['total_today'] = $todaySchedules->count();

            foreach ($todaySchedules as $sched) {
                // Jika sudah ada sesi hari ini, abaikan karena sudah masuk di atas
                if (in_array($sched->id, $todaySessionScheduleIds)) {
                    continue;
                }

                $schedStart = Carbon::parse($today . ' ' . $sched->start_time);
                $schedEnd = Carbon::parse($today . ' ' . $sched->end_time);

                $statusKey = 'waiting';
                $statusLabel = 'Menunggu Jam Masuk';
                $statusBadgeClass = 'bg-slate-100 text-slate-700 border-slate-200';
                $isLive = false;

                if ($now->greaterThan($schedEnd)) {
                    // Waktu jadwal sudah lewat dan guru tidak membuka sesi
                    $statusKey = 'missed';
                    $statusLabel = 'Tidak Absen Sama Sekali';
                    $statusBadgeClass = 'bg-rose-50 text-rose-700 border-rose-200';
                    $kpi['missed_or_late']++;
                } elseif ($now->greaterThanOrEqualTo($schedStart->copy()->subMinutes(15))) {
                    // Waktu sudah masuk (atau dalam toleransi), tapi belum scan
                    $statusKey = 'pending';
                    $statusLabel = $now->greaterThan($schedStart->copy()->addMinutes(15))
                        ? 'Tidak Absen Sama Sekali'
                        : 'Belum Absen';
                    $statusBadgeClass = 'bg-amber-50 text-amber-700 border-amber-200';
                    $isLive = true;
                    if ($now->greaterThan($schedStart->copy()->addMinutes(15))) {
                        $kpi['missed_or_late']++;
                    }
                }

                $rows[] = [
                    'id' => 'sched_' . $sched->id . '_' . $today,
                    'session_id' => null,
                    'type' => 'realtime',
                    'is_today' => true,
                    'is_live' => $isLive,
                    'date' => $today,
                    'date_formatted' => Carbon::parse($today)->format('d/m/Y'),
                    'day' => $todayIndo,
                    'teacher_name' => $sched->teacher?->user?->name ?? 'Guru',
                    'teacher_code' => $sched->teacher?->teacher_code ?? '-',
                    'class_name' => $sched->classRoom?->name ?? 'Kelas',
                    'class_room' => $sched->classRoom?->room ?? '-',
                    'subject_name' => $sched->subject?->name ?? 'Mata Pelajaran',
                    'schedule_time' => Carbon::parse($sched->start_time)->format('H:i') . ' - ' . Carbon::parse($sched->end_time)->format('H:i'),
                    'actual_start' => '-',
                    'actual_end' => '-',
                    'duration_text' => '-',
                    'is_late' => ($statusKey === 'missed' || ($statusKey === 'pending' && $now->greaterThan($schedStart->copy()->addMinutes(15)))),
                    'status_key' => $statusKey,
                    'status_label' => $statusLabel,
                    'status_badge_class' => $statusBadgeClass,
                    'student_attendance' => '-',
                    'material' => '-',
                    'notes' => '-',
                ];
            }
        }

        // Filter status jika di-set
        if ($filterStatus !== 'all') {
            $rows = array_values(array_filter($rows, function ($r) use ($filterStatus) {
                if ($filterStatus === 'ongoing') {
                    return $r['status_key'] === 'ongoing';
                }
                if ($filterStatus === 'completed') {
                    return $r['status_key'] === 'completed';
                }
                if ($filterStatus === 'late') {
                    return $r['is_late'] === true;
                }
                if ($filterStatus === 'missed_pending') {
                    return in_array($r['status_key'], ['missed', 'pending']);
                }
                return true;
            }));
        }

        // Urutkan: Live ongoing paling atas, lalu hari ini, lalu historical descending
        usort($rows, function ($a, $b) {
            // Ongoing live always first
            if ($a['status_key'] === 'ongoing' && $b['status_key'] !== 'ongoing') {
                return -1;
            }
            if ($b['status_key'] === 'ongoing' && $a['status_key'] !== 'ongoing') {
                return 1;
            }

            // Next, compare date descending
            if ($a['date'] !== $b['date']) {
                return strcmp($b['date'], $a['date']);
            }

            // Same date: compare time descending
            return strcmp($b['schedule_time'], $a['schedule_time']);
        });

        return response()->json([
            'success' => true,
            'timestamp' => now()->format('H:i:s'),
            'date_now' => now()->format('d/m/Y'),
            'kpi' => $kpi,
            'total_rows' => count($rows),
            'data' => $rows,
        ]);
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}