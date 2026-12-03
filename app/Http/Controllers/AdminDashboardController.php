<?php

namespace App\Http\Controllers;

use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\ValidationException;

use App\Models\Attendance;
use App\Models\User;
use App\Models\ClassRoom;
use App\Models\Schedule;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeacherCodeSubject;
use App\Models\ClassSession;
use Carbon\Carbon;

class AdminDashboardController extends Controller
{
    /**
     * Pastikan user adalah admin.
     */
    private function checkAdmin()
    {
        if (!Auth::check() || !in_array(strtolower(Auth::user()->role), ['admin', 'superadmin'], true)) {
            abort(403);
        }
    }

    private function tenantScopedExists(string $table): Exists
    {
        $rule = Rule::exists($table, 'id');
        $user = Auth::user();

        if (! $user || in_array(strtolower((string) $user->role), ['superadmin', 'super_admin'], true)) {
            return $rule;
        }

        $schoolId = $user->getAttribute('school_id');

        return $rule->where(function (QueryBuilder $query) use ($table, $schoolId): void {
            if ($table === 'teachers') {
                $query->whereIn(
                    'user_id',
                    DB::table('users')->select('id')->where('school_id', $schoolId)
                );

                return;
            }

            $query->where('school_id', $schoolId);
        });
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

    public function siswa(Request $request)
    {
        $this->checkAdmin();

        $search = trim($request->query('search', ''));
        $sort = $request->query('sort', 'latest');
        $sortOptions = [
            'name_asc' => ['name', 'asc'],
            'name_desc' => ['name', 'desc'],
            'latest' => ['created_at', 'desc'],
            'oldest' => ['created_at', 'asc'],
        ];
        [$sortColumn, $sortDirection] = $sortOptions[$sort] ?? $sortOptions['latest'];
        $students = User::whereRaw("LOWER(role) = 'siswa'")
            ->with('classes')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('nis', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhereHas('classes', fn ($classQuery) => $classQuery->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderBy($sortColumn, $sortDirection)
            ->get();

        $classes = ClassRoom::orderBy('name')->get();

        return view(
            'auth.admin.siswa.index',
            compact('students', 'classes', 'search', 'sort')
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
            $this->tenantScopedExists('classes'),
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
    $user = $student;

    return view(
        'auth.admin.siswa.edit',
        compact('student', 'user', 'classes')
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

        'nis' => [
            'nullable',
            'string',
            'max:50',
            'unique:users,nis,' . $student->id,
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
            $this->tenantScopedExists('classes'),
        ],
    ]);

    $student->name = $validated['name'];
    $student->nis = $validated['nis'] ?? null;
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

public function siswaBulkDestroy(Request $request)
{
    $this->checkAdmin();

    $validated = $request->validate([
        'selected_ids' => ['required', 'array', 'min:1'],
        'selected_ids.*' => ['integer', 'exists:users,id'],
    ]);

    User::whereIn('id', $validated['selected_ids'])
        ->whereRaw("LOWER(role) = 'siswa'")
        ->delete();

    return redirect()->route('admin.siswa')->with('success', count($validated['selected_ids']) . ' siswa berhasil dihapus.');
}


    /*
    |--------------------------------------------------------------------------
    | GURU
    |--------------------------------------------------------------------------
    */

    public function guru(Request $request)
    {
        $this->checkAdmin();

        $search = trim($request->query('search', ''));
        $sort = $request->query('sort', 'latest');
        $sortOptions = [
            'name_asc' => ['name', 'asc'],
            'name_desc' => ['name', 'desc'],
            'latest' => ['created_at', 'desc'],
            'oldest' => ['created_at', 'asc'],
        ];
        [$sortColumn, $sortDirection] = $sortOptions[$sort] ?? $sortOptions['latest'];
        $teachers = User::whereRaw("LOWER(role) = 'guru'")
            ->with('teacher.codeSubjects.subject')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhereHas('teacher.codeSubjects', function ($codeQuery) use ($search): void {
                            $codeQuery->where('code', 'like', "%{$search}%")
                                ->orWhereHas('subject', fn ($subjectQuery) => $subjectQuery->where('name', 'like', "%{$search}%"));
                        });
                });
            })
            ->orderBy($sortColumn, $sortDirection)
            ->get();

        // Dibutuhkan oleh halaman Data Guru
        return view(
            'auth.admin.guru.index',
            compact('teachers', 'search', 'sort')
        );
    }

    public function guruCreate()
    {
        $this->checkAdmin();

        $subjects = Subject::orderBy('name')->get();

        return view(
            'auth.admin.guru.create',
            compact('subjects')
        );
    }

    public function guruStore(Request $request)
    {
        $this->checkAdmin();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);
        $pairs = $this->validateTeacherCodeSubjects($request);

        DB::transaction(function () use ($validated, $pairs): void {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => bcrypt($validated['password']),
                'role' => 'guru',
            ]);

            $teacher = Teacher::create([
                'user_id' => $user->id,
                'teacher_code' => '',
            ]);
            $teacher->syncCodeSubjects($pairs);
        });

        return redirect()->route('admin.guru')->with('success', 'Guru berhasil ditambahkan.');
    }
    public function guruEdit($teacher)
    {
        $this->checkAdmin();

        $teacherUser = User::with('teacher.codeSubjects')->findOrFail($teacher);

        $subjects = Subject::orderBy('name')->get();

        return view(
            'auth.admin.guru.edit',
            [
                'teacher' => $teacherUser,
                'teacherRecord' => $teacherUser->teacher,
                'codeSubjects' => $teacherUser->teacher?->codeSubjects ?? collect(),
                'user' => $teacherUser,
                'subjects' => $subjects,
            ]
        );
    }

    public function guruUpdate(Request $request, $teacher)
    {
        $this->checkAdmin();

        $user = User::with('teacher.codeSubjects')->find($teacher);
        if (!$user) {
            $teacherObj = Teacher::with('user.codeSubjects')->find($teacher);
            $user = $teacherObj?->user;
        }

        if (!$user) {
            abort(404, 'Data guru tidak ditemukan.');
        }

        $teacherRecord = $user->teacher;

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);
        $pairs = $this->validateTeacherCodeSubjects($request, $teacherRecord);

        DB::transaction(function () use ($user, $validated, $pairs, $teacherRecord): void {
            $user->name = $validated['name'];
            $user->email = $validated['email'];

            if (!empty($validated['password'])) {
                $user->password = bcrypt($validated['password']);
            }

            $user->save();

            if ($teacherRecord) {
                $teacherRecord->syncCodeSubjects($pairs);
            } else {
                $teacherRecord = Teacher::create([
                    'user_id' => $user->id,
                    'teacher_code' => '',
                ]);
                $teacherRecord->syncCodeSubjects($pairs);
            }
        });

        return redirect()
            ->route('admin.guru')
            ->with('success', 'Data guru berhasil diperbarui.');
    }

    private function validateTeacherCodeSubjects(Request $request, ?Teacher $teacher = null): array
    {
        $validated = $request->validate([
            'code_subjects' => ['required', 'array', 'min:1'],
            'code_subjects.*.code' => ['required', 'string', 'max:50'],
            'code_subjects.*.subject_id' => ['required', 'integer', 'exists:subjects,id'],
        ]);

        $pairs = collect($validated['code_subjects'])
            ->map(fn (array $pair) => [
                'code' => strtoupper(trim($pair['code'])),
                'subject_id' => (int) $pair['subject_id'],
            ]);
        $codes = $pairs->pluck('code');
        $subjectIds = $pairs->pluck('subject_id');

        if ($codes->unique()->count() !== $codes->count()) {
            throw ValidationException::withMessages([
                'code_subjects' => 'Kode guru tidak boleh berulang dalam satu data guru.',
            ]);
        }

        if ($codes->contains('')) {
            throw ValidationException::withMessages([
                'code_subjects' => 'Kode guru tidak boleh kosong.',
            ]);
        }

        if ($subjectIds->unique()->count() !== $subjectIds->count()) {
            throw ValidationException::withMessages([
                'code_subjects' => 'Setiap mata pelajaran hanya boleh dipasangkan dengan satu kode pada data guru ini.',
            ]);
        }

        $codeInUse = TeacherCodeSubject::whereIn('code', $codes)
            ->when($teacher, fn ($query) => $query->where('teacher_id', '!=', $teacher->id))
            ->exists();
        if ($codeInUse) {
            throw ValidationException::withMessages([
                'code_subjects' => 'Salah satu kode guru sudah digunakan oleh guru lain.',
            ]);
        }

        return $pairs->all();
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

    public function guruBulkDestroy(Request $request)
    {
        $this->checkAdmin();

        $validated = $request->validate([
            'selected_ids' => ['required', 'array', 'min:1'],
            'selected_ids.*' => ['integer', 'exists:users,id'],
        ]);

        User::whereIn('id', $validated['selected_ids'])
            ->whereRaw("LOWER(role) = 'guru'")
            ->delete();

        return redirect()->route('admin.guru')->with('success', count($validated['selected_ids']) . ' guru berhasil dihapus.');
    }

    /*
    |--------------------------------------------------------------------------
    | KELAS
    |--------------------------------------------------------------------------
    */

    public function kelas(Request $request)
    {
        $this->checkAdmin();

        $search = trim($request->query('search', ''));
        $classes = ClassRoom::withCount('students')
            ->withCount(['schedules as schedules_count' => fn ($query) => $query->where('is_active', true)])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('room', 'like', "%{$search}%")
                        ->orWhere('qr_token', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->get();

        return view(
            'auth.admin.kelas.index',
            compact('classes', 'search')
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

    public function kelasBulkDestroy(Request $request)
    {
        $this->checkAdmin();

        $validated = $request->validate([
            'selected_ids' => ['required', 'array', 'min:1'],
            'selected_ids.*' => ['integer', $this->tenantScopedExists('classes')],
        ]);

        ClassRoom::whereIn('id', $validated['selected_ids'])->delete();

        return redirect()->route('admin.kelas')->with('success', count($validated['selected_ids']) . ' kelas berhasil dihapus.');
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

public function mataPelajaran(Request $request)
{
    $this->checkAdmin();

    $search = trim($request->query('search', ''));
    $subjects = Subject::when($search !== '', function ($query) use ($search): void {
        $query->where(function ($query) use ($search): void {
            $query->where('name', 'like', "%{$search}%")
                ->orWhere('code', 'like', "%{$search}%");
        });
    })->orderBy('name')->get();

    return view(
        'auth.admin.mata-pelajaran.index',
        compact('subjects', 'search')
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
        'code' => [
            'required',
            'string',
            'max:50',
            'alpha_dash',
            'unique:subjects,code',
        ],
    ]);

    Subject::create([
        'name' => $validated['name'],
        'code' => strtoupper($validated['code']),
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
        'code' => [
            'required',
            'string',
            'max:50',
            'alpha_dash',
            'unique:subjects,code,' . $subject->id,
        ],
    ]);

    $subject->update([
        'name' => $validated['name'],
        'code' => strtoupper($validated['code']),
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

public function mataPelajaranBulkDestroy(Request $request)
{
    $this->checkAdmin();

    $validated = $request->validate([
        'selected_ids' => ['required', 'array', 'min:1'],
        'selected_ids.*' => ['integer', 'exists:subjects,id'],
    ]);

    Subject::whereIn('id', $validated['selected_ids'])->delete();

    return redirect()->route('admin.mata-pelajaran')->with('success', count($validated['selected_ids']) . ' mata pelajaran berhasil dihapus.');
}

   /*
|--------------------------------------------------------------------------
| JADWAL
|--------------------------------------------------------------------------
*/

public function jadwal(Request $request)
{
    $this->checkAdmin();

    $filters = $request->validate([
        'search' => ['nullable', 'string', 'max:100'],
        'day' => ['nullable', 'in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu,Minggu'],
        'class_id' => ['nullable', 'integer', $this->tenantScopedExists('classes')],
        'teacher_id' => ['nullable', 'integer', $this->tenantScopedExists('teachers')],
        'subject_id' => ['nullable', 'integer', 'exists:subjects,id'],
    ]);

    $schedulesQuery = Schedule::with([
        'teacher.user',
        'teacher.codeSubjects',
        'classRoom',
        'subject',
    ])
        ->where('is_active', true)
        ->when($filters['search'] ?? null, function ($query, $search) {
            $search = '%' . $search . '%';
            $query->where(function ($query) use ($search) {
                $query->whereHas('classRoom', function ($query) use ($search) {
                    $query->where('name', 'like', $search)
                        ->orWhere('room', 'like', $search);
                })->orWhereHas('subject', function ($query) use ($search) {
                    $query->where('name', 'like', $search)
                        ->orWhere('code', 'like', $search);
                })->orWhereHas('teacher.user', function ($query) use ($search) {
                    $query->where('name', 'like', $search);
                })->orWhereHas('teacher', function ($query) use ($search) {
                    $query->where('teacher_code', 'like', $search);
                })->orWhereHas('teacher.codeSubjects', function ($query) use ($search) {
                    $query->where('code', 'like', $search);
                });
            });
        })
        ->when($filters['day'] ?? null, fn ($query, $day) => $query->where('day', $day))
        ->when($filters['class_id'] ?? null, fn ($query, $classId) => $query->where('class_id', $classId))
        ->when($filters['teacher_id'] ?? null, fn ($query, $teacherId) => $query->where('teacher_id', $teacherId))
        ->when($filters['subject_id'] ?? null, fn ($query, $subjectId) => $query->where('subject_id', $subjectId));

    $schedules = $schedulesQuery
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

    $filterClasses = ClassRoom::orderBy('name')->get();
    $filterTeachers = Teacher::with('user')->get()->sortBy(fn ($teacher) => strtolower($teacher->user?->name ?? ''));
    $filterSubjects = Subject::orderBy('name')->get();

    return view(
        'auth.admin.jadwal.index',
        compact('schedules', 'filterClasses', 'filterTeachers', 'filterSubjects', 'filters')
    );
}


public function jadwalCreate()
{
    $this->checkAdmin();

    $teacherOptions = $this->scheduleTeacherOptions();

    $classes = ClassRoom::orderBy('name')->get();

    $days = [
        'Senin',
        'Selasa',
        'Rabu',
        'Kamis',
        'Jumat'
    ];

    return view(
        'auth.admin.jadwal.create',
        compact(
            'teacherOptions',
            'classes',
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
            $this->tenantScopedExists('teachers'),
        ],

        'subject_id' => ['required', 'integer', 'exists:subjects,id'],

        'class_id' => [
            'required',
            'integer',
            $this->tenantScopedExists('classes'),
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

    $this->ensureTeacherSubjectPair($validated['teacher_id'], $validated['subject_id']);
    $this->ensureScheduleDoesNotOverlap($validated);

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

    $teacherOptions = $this->scheduleTeacherOptions();

    $classes = ClassRoom::orderBy('name')->get();

    $days = [
        'Senin',
        'Selasa',
        'Rabu',
        'Kamis',
        'Jumat'
    ];

    return view(
        'auth.admin.jadwal.edit',
        compact(
            'schedule',
            'teacherOptions',
            'classes',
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
            $this->tenantScopedExists('teachers'),
        ],

        'subject_id' => ['required', 'integer', 'exists:subjects,id'],

        'class_id' => [
            'required',
            'integer',
            $this->tenantScopedExists('classes'),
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

    $this->ensureTeacherSubjectPair($validated['teacher_id'], $validated['subject_id']);
    $this->ensureScheduleDoesNotOverlap($validated, $schedule);

    $schedule->update($validated);

    return redirect()
        ->route('admin.jadwal')
        ->with('success', 'Jadwal berhasil diperbarui.');
}

private function ensureScheduleDoesNotOverlap(array $validated, ?Schedule $scheduleToIgnore = null): void
{
    $startTime = $validated['start_time'] . ':00';
    $endTime = $validated['end_time'] . ':00';

    $query = Schedule::query()
        ->where('day', $validated['day'])
        ->where(function ($query) use ($validated): void {
            $query->where('teacher_id', $validated['teacher_id'])
                ->orWhere('class_id', $validated['class_id']);
        });

    if ($scheduleToIgnore !== null) {
        $query->where('id', '!=', $scheduleToIgnore->getKey());
    }

    $overlaps = $query->get(['start_time', 'end_time'])
        ->contains(function (Schedule $existingSchedule) use ($startTime, $endTime): bool {
            $existingStart = Carbon::parse($existingSchedule->start_time)->format('H:i:s');
            $existingEnd = Carbon::parse($existingSchedule->end_time)->format('H:i:s');

            return $existingStart < $endTime && $existingEnd > $startTime;
        });

    if ($overlaps) {
        throw ValidationException::withMessages([
            'start_time' => 'Jadwal bertumpang tindih dengan jadwal lain untuk guru atau kelas yang sama.',
        ]);
    }
}

private function scheduleTeacherOptions()
{
    return Teacher::with(['user', 'codeSubjects.subject'])
        ->whereHas('user', fn ($query) => $query->whereRaw("LOWER(role) = 'guru'"))
        ->get()
        ->flatMap(function (Teacher $teacher) {
            return $teacher->codeSubjects
                ->filter(fn (TeacherCodeSubject $pair) => $pair->subject)
                ->map(fn (TeacherCodeSubject $pair) => [
                    'teacher_id' => $teacher->id,
                    'subject_id' => $pair->subject_id,
                    'code' => $pair->code,
                    'teacher_name' => $teacher->user->name ?? 'Guru #' . $teacher->id,
                    'subject_name' => $pair->subject->name,
                ]);
        })
        ->sortBy(fn (array $option) => strtolower($option['teacher_name'] . ' ' . $option['code']))
        ->values();
}

private function ensureTeacherSubjectPair(int $teacherId, int $subjectId): void
{
    if (!TeacherCodeSubject::where('teacher_id', $teacherId)->where('subject_id', $subjectId)->exists()) {
        throw ValidationException::withMessages([
            'teacher_id' => 'Mata pelajaran tidak sesuai dengan pasangan kode guru yang dipilih.',
        ]);
    }
}


public function jadwalDestroy(Schedule $schedule)
{
    $this->checkAdmin();

    $schedule->delete();

    return redirect()
        ->route('admin.jadwal')
        ->with('success', 'Jadwal berhasil dihapus.');
}

public function jadwalBulkDestroy(Request $request)
{
    $this->checkAdmin();

    $validated = $request->validate([
        'selected_ids' => ['required', 'array', 'min:1'],
        'selected_ids.*' => ['integer', 'exists:schedules,id'],
    ]);

    Schedule::whereIn('id', $validated['selected_ids'])->delete();

    return redirect()->route('admin.jadwal')->with('success', count($validated['selected_ids']) . ' jadwal berhasil dihapus.');
}

    /*
    |--------------------------------------------------------------------------
    | ABSENSI
    |--------------------------------------------------------------------------
    */

    public function absensi(Request $request)
    {
        $this->checkAdmin();

        $classes = ClassRoom::orderBy('name')->get();
        $days    = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];
        $jpOptions = Schedule::query()
            ->where('is_active', true)
            ->orderBy('start_time')
            ->get(['day', 'start_time', 'end_time'])
            ->groupBy('day')
            ->flatMap(function ($schedules) {
                return $schedules->unique(fn ($schedule) => $schedule->start_time . '|' . $schedule->end_time)
                    ->values()
                    ->keys()
                    ->map(fn ($index) => $index + 1);
            })
            ->unique()
            ->sort()
            ->values();

        return view(
            'auth.admin.absensi.index',
            compact('classes', 'days', 'jpOptions')
        );
    }

    public function absensiData(Request $request)
    {
        $this->checkAdmin();

        $query = ClassSession::with([
            'schedule.classRoom.students',
            'schedule.subject',
            'teacher.user',
            'attendances.student',
        ]);

        if ($request->filled('class_id') && $request->class_id !== 'all') {
            $query->whereHas('schedule', function ($q) use ($request) {
                $q->where('class_id', $request->class_id);
            });
        }

        if ($request->filled('day') && $request->day !== 'all') {
            $query->whereHas('schedule', function ($q) use ($request) {
                $q->where('day', $request->day);
            });
        }

        if ($request->filled('date')) {
            $query->whereDate('session_date', $request->date);
        }

        if ($request->filled('jp') && $request->jp !== 'all') {
            $jp = (int) $request->jp;
            $query->whereHas('schedule', function ($scheduleQuery) use ($jp) {
                $scheduleQuery
                    ->where('is_active', true)
                    ->where(function ($dayQuery) use ($jp) {
                        $days = Schedule::query()
                            ->where('is_active', true)
                            ->select(['day', 'start_time', 'end_time'])
                            ->orderBy('start_time')
                            ->get()
                            ->groupBy('day');

                        foreach ($days as $day => $schedules) {
                            $slot = $schedules
                                ->unique(fn ($schedule) => $schedule->start_time . '|' . $schedule->end_time)
                                ->values()
                                ->get($jp - 1);
                            if ($slot) {
                                $dayQuery->orWhere(function ($slotQuery) use ($day, $slot) {
                                    $slotQuery->where('day', $day)
                                        ->where('start_time', $slot->start_time)
                                        ->where('end_time', $slot->end_time);
                                });
                            }
                        }
                    });
            });
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->whereHas('teacher.user', function ($teacherQuery) use ($search) {
                    $teacherQuery->where('name', 'like', "%{$search}%");
                })->orWhereHas('schedule.subject', function ($subjectQuery) use ($search) {
                    $subjectQuery->where('name', 'like', "%{$search}%");
                })->orWhereHas('schedule.classRoom.students', function ($studentQuery) use ($search) {
                    $studentQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('nis', 'like', "%{$search}%");
                });
            });
        }

        $sessions = $query->latest('session_date')
            ->latest('start_time')
            ->limit(100)
            ->get();

        $filterStatus = $request->query('status', 'all');
        $search = trim($request->query('search', ''));
        $rows = collect();

        foreach ($sessions as $session) {
            $schedule = $session->schedule;
            $classRoom = $schedule?->classRoom;
            if (!$classRoom) {
                continue;
            }

            $attendanceMap = $session->attendances->keyBy('student_id');
            foreach ($classRoom->students as $student) {
                $attendance = $attendanceMap->get($student->id);
                $status = $attendance?->status ?? 'absent';
                $statusKey = in_array($status, ['alfa', 'absent']) ? 'alfa' : $status;

                if ($filterStatus !== 'all') {
                    $allowedStatuses = match ($filterStatus) {
                        'hadir' => ['hadir', 'present'],
                        'terlambat' => ['terlambat', 'late'],
                        'alfa' => ['alfa', 'absent'],
                        default => [$filterStatus],
                    };
                    if (!in_array($status, $allowedStatuses, true)) {
                        continue;
                    }
                }

                if ($search !== '' && !str_contains(strtolower($student->name . ' ' . $student->nis), strtolower($search))) {
                    continue;
                }

                $rows->push([
                    'id' => $session->id . '_' . $student->id,
                    'date' => $session->session_date?->format('Y-m-d'),
                    'date_formatted' => $session->session_date?->format('d/m/Y') ?? '-',
                    'day' => $schedule->day ?? '-',
                    'student_name' => $student->name,
                    'student_nis' => $student->nis ?? '-',
                    'teacher_name' => $session->teacher?->user?->name ?? 'Guru',
                    'class_name' => $classRoom->name ?? 'Kelas',
                    'class_room' => $classRoom->room ?? '-',
                    'subject_name' => $schedule->subject?->name ?? 'Mata Pelajaran',
                    'schedule_time' => $schedule
                        ? Carbon::parse($schedule->start_time)->format('H:i') . ' - ' . Carbon::parse($schedule->end_time)->format('H:i')
                        : '-',
                    'attendance_time' => $attendance?->attendance_time?->format('H:i:s') ?? '-',
                    'status' => $status,
                    'status_label' => match ($statusKey) {
                        'hadir', 'present' => 'Hadir',
                        'izin' => 'Izin',
                        'sakit' => 'Sakit',
                        'alfa' => $attendance ? 'Alfa' : 'Belum Absen',
                        'terlambat', 'late' => 'Terlambat',
                        default => ucfirst($status),
                    },
                    'notes' => $attendance?->notes ?? '-',
                    'session_status' => $session->status ?? '-',
                ]);
            }
        }

        $statusCounts = $rows->groupBy(function ($row) {
            return in_array($row['status'], ['hadir', 'present']) ? 'hadir' : (in_array($row['status'], ['alfa', 'absent']) ? 'alfa' : (in_array($row['status'], ['terlambat', 'late']) ? 'terlambat' : $row['status']));
        });

        return response()->json([
            'success' => true,
            'timestamp' => now()->format('H:i:s'),
            'kpi' => [
                'total' => $rows->count(),
                'hadir' => $statusCounts->get('hadir', collect())->count(),
                'terlambat' => $statusCounts->get('terlambat', collect())->count(),
                'izin' => $statusCounts->get('izin', collect())->count(),
                'sakit' => $statusCounts->get('sakit', collect())->count(),
                'alfa' => $statusCounts->get('alfa', collect())->count(),
            ],
            'total_rows' => $rows->count(),
            'data' => $rows->values(),
        ]);
    }

    /*
     * Legacy implementation retained below in git history.
     */
    /*
        $query->whereHas('classSession', function ($q) use ($request) {
                $q->whereDate('session_date', $request->date);
            });
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $statusValues = match ($request->status) {
                'hadir' => ['hadir', 'present'],
                'alfa' => ['alfa', 'absent'],
                default => [$request->status],
            };

            $query->whereIn('status', $statusValues);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->whereHas('student', function ($studentQuery) use ($search) {
                    $studentQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('nis', 'like', "%{$search}%");
                })->orWhereHas('classSession.teacher.user', function ($teacherQuery) use ($search) {
                    $teacherQuery->where('name', 'like', "%{$search}%");
                })->orWhereHas('classSession.schedule.subject', function ($subjectQuery) use ($search) {
                    $subjectQuery->where('name', 'like', "%{$search}%");
                });
            });
        }

        $attendances = $query->latest('attendance_time')->latest('id')->limit(500)->get();
        $rows = $attendances->map(function (Attendance $attendance) {
            $session = $attendance->classSession;
            $schedule = $session?->schedule;

            return [
                'id' => $attendance->id,
                'date' => $session?->session_date?->format('Y-m-d'),
                'date_formatted' => $session?->session_date?->format('d/m/Y') ?? '-',
                'day' => $schedule?->day ?? '-',
                'student_name' => $attendance->student?->name ?? 'Siswa',
                'student_nis' => $attendance->student?->nis ?? '-',
                'teacher_name' => $session?->teacher?->user?->name ?? 'Guru',
                'class_name' => $schedule?->classRoom?->name ?? 'Kelas',
                'class_room' => $schedule?->classRoom?->room ?? '-',
                'subject_name' => $schedule?->subject?->name ?? 'Mata Pelajaran',
                'schedule_time' => $schedule
                    ? Carbon::parse($schedule->start_time)->format('H:i') . ' - ' . Carbon::parse($schedule->end_time)->format('H:i')
                    : '-',
                'attendance_time' => $attendance->attendance_time?->format('H:i:s') ?? '-',
                'status' => $attendance->status ?? '-',
                'status_label' => match ($attendance->status) {
                    'hadir', 'present' => 'Hadir',
                    'izin' => 'Izin',
                    'sakit' => 'Sakit',
                    'alfa', 'absent' => 'Alfa',
                    'late' => 'Terlambat',
                    default => ucfirst($attendance->status ?? '-'),
                },
                'notes' => $attendance->notes ?? '-',
                'session_status' => $session?->status ?? '-',
            ];
        })->values();

        $statusCounts = $attendances->groupBy(function ($attendance) {
            return in_array($attendance->status, ['hadir', 'present']) ? 'hadir' : $attendance->status;
        });

        return response()->json([
            'success' => true,
            'timestamp' => now()->format('H:i:s'),
            'kpi' => [
                'total' => $attendances->count(),
                'hadir' => $statusCounts->get('hadir', collect())->count(),
                'izin' => $statusCounts->get('izin', collect())->count(),
                'sakit' => $statusCounts->get('sakit', collect())->count(),
                'alfa' => $statusCounts->get('alfa', collect())->count() + $statusCounts->get('absent', collect())->count(),
            ],
            'total_rows' => $rows->count(),
            'data' => $rows,
        ]);
    }
    */


    public function absensiExport()
    {
        $this->checkAdmin();

        // Export rekap absensi GURU (ClassSession)
        $sessions = ClassSession::with([
            'schedule.classRoom',
            'schedule.subject',
            'teacher.user',
            'attendances',
        ])
        ->orderByDesc('session_date')
        ->orderByDesc('start_time')
        ->get();

        $filename = 'rekap-absensi-guru-' . now()->format('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use ($sessions) {
            $handle = fopen('php://output', 'w');

            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF)); // UTF-8 BOM

            fputcsv($handle, [
                'No',
                'Tanggal',
                'Hari',
                'Jam Mulai (Jadwal)',
                'Jam Selesai (Jadwal)',
                'Jam Scan Masuk',
                'Jam Selesai Aktual',
                'Nama Guru',
                'Kode Guru',
                'Kelas',
                'Ruangan',
                'Mata Pelajaran',
                'Status Sesi',
                'Siswa Hadir',
                'Total Siswa Absen',
                'Materi',
                'Catatan',
            ]);

            foreach ($sessions as $idx => $sess) {
                $schedule    = $sess->schedule;
                $hadirCount  = $sess->attendances->where('status', 'hadir')->count();
                $totalAbsen  = $sess->attendances->count();

                fputcsv($handle, [
                    $idx + 1,
                    $sess->session_date ? $sess->session_date->format('Y-m-d') : '-',
                    $schedule?->day ?? '-',
                    $schedule?->start_time ?? '-',
                    $schedule?->end_time ?? '-',
                    $sess->start_time ? $sess->start_time->format('H:i') : '-',
                    $sess->end_time   ? $sess->end_time->format('H:i')   : '-',
                    $sess->teacher?->user?->name ?? '-',
                    $sess->teacher?->teacher_code ?? '-',
                    $schedule?->classRoom?->name ?? '-',
                    $schedule?->classRoom?->room ?? '-',
                    $schedule?->subject?->name ?? '-',
                    strtoupper($sess->status ?? '-'),
                    $hadirCount,
                    $totalAbsen,
                    $sess->material ?? '-',
                    $sess->notes ?? '-',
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
        $days = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];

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
        $dayAliases = [
            'minggu' => ['Minggu', 'Sunday'],
            'senin' => ['Senin', 'Monday'],
            'selasa' => ['Selasa', 'Tuesday'],
            'rabu' => ['Rabu', 'Wednesday'],
            'kamis' => ['Kamis', 'Thursday'],
            'jumat' => ['Jumat', 'Friday'],
            'sabtu' => ['Sabtu', 'Saturday'],
        ];

        $now = now();
        $today = $now->toDateString();

        $filterDay = $request->query('day', 'all');
        $filterDate = $request->query('date');
        $filterClassId = $request->query('class_id', 'all');
        $filterStatus = $request->query('status', 'all');
        $search = trim($request->query('search', ''));
        $perPage = 100;
        $page = max(1, (int) $request->query('page', 1));
        $filterDayValues = $dayAliases[strtolower(trim($filterDay))] ?? [$filterDay];
        $filterDayLowerValues = array_map('strtolower', $filterDayValues);

        // Tanggal spesifik menjadi filter utama jika dipilih.
        if ($filterDate) {
            try {
                $filterDate = Carbon::createFromFormat('!Y-m-d', $filterDate)->format('Y-m-d');
            } catch (\Throwable $e) {
                $filterDate = null;
            }
        }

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
        if ($filterDate) {
            $sessionsQuery->whereDate('session_date', $filterDate);
        } elseif ($filterDay === 'today') {
            $sessionsQuery->whereDate('session_date', $today);
        } elseif ($filterDay !== 'all' && $filterDay !== 'today') {
            $sessionsQuery->whereHas('schedule', function ($q) use ($filterDayLowerValues) {
                $q->whereIn(DB::raw('LOWER(day)'), $filterDayLowerValues);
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

        // Tampilkan seluruh histori saat "Semua Hari" dipilih. Tampilan real-time
        // tetap dibatasi agar refresh berkala tidak membebani VPS.
        $sessionsQuery->orderByDesc('session_date')
            ->orderByDesc('start_time');

        if ($filterDay === 'today' && !$filterDate) {
            $sessionsQuery->limit(100);
        }

        $sessions = $sessionsQuery->get();

        // 2. Ambil jadwal yang belum membuka sesi untuk mendeteksi guru yang belum hadir.
        // Pada histori lengkap, buat satu entri untuk setiap tanggal agar jadwal yang
        // terlewat tetap terlihat meskipun tidak pernah membuat ClassSession.
        $scheduleEntries = [];
        $scheduleDates = [];

        if ($filterDate) {
            $scheduleDates[] = $filterDate;
        } elseif ($filterDay === 'all' || ($filterDay !== 'today' && $filterDay !== 'specific_date')) {
            $historyStartDates = array_filter([
                ClassSession::query()->min('session_date'),
                Schedule::query()->min('created_at'),
            ]);
            $historyStartDate = collect($historyStartDates)
                ->map(fn ($date) => Carbon::parse($date))
                ->sortBy(fn (Carbon $date) => $date->getTimestamp())
                ->first();
            $date = $historyStartDate
                ? $historyStartDate->copy()->startOfDay()
                : Carbon::parse($today)->startOfDay();
            $lastDate = Carbon::parse($today)->startOfDay();

            while ($date->lessThanOrEqualTo($lastDate)) {
                $dateDayEnglish = $date->format('l');
                $dateDay = $dayMap[$dateDayEnglish] ?? $dateDayEnglish;
                if ($filterDay === 'all'
                    || in_array(strtolower($dateDay), $filterDayLowerValues, true)
                    || in_array(strtolower($dateDayEnglish), $filterDayLowerValues, true)) {
                    $scheduleDates[] = $date->toDateString();
                }
                $date->addDay();
            }
        } elseif ($filterDay === 'today') {
            $scheduleDates[] = $today;
        }

        $schedQuery = Schedule::with([
            'classRoom',
            'subject',
            'teacher.user',
        ]);

        if (Schema::hasColumn('schedules', 'is_active')) {
            $schedQuery->where('is_active', true);
        }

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

        $availableSchedules = $schedQuery->orderBy('start_time')->get();

        foreach ($scheduleDates as $scheduleDate) {
            $scheduleDayEnglish = Carbon::parse($scheduleDate)->format('l');
            $scheduleDay = $dayMap[$scheduleDayEnglish] ?? $scheduleDayEnglish;
            $scheduleComparisonTime = match (true) {
                $scheduleDate < $today => Carbon::parse($scheduleDate . ' 23:59:59'),
                $scheduleDate > $today => Carbon::parse($scheduleDate . ' 00:00:00'),
                default => $now,
            };
            $schedulesForDate = $availableSchedules->filter(function ($schedule) use ($scheduleDay, $scheduleDayEnglish) {
                $scheduleDayValues = [
                    strtolower($scheduleDay),
                    strtolower($scheduleDayEnglish),
                ];

                return in_array(strtolower($schedule->day), $scheduleDayValues, true);
            });

            $scheduleEntries[] = [
                'date' => $scheduleDate,
                'day' => $scheduleDay,
                'comparison_time' => $scheduleComparisonTime,
                'schedules' => $schedulesForDate,
            ];
        }

        $scheduleSessionKeys = $sessions->mapWithKeys(function ($session) {
            return [$session->schedule_id . '_' . Carbon::parse($session->session_date)->toDateString() => true];
        });

        $rows = [];
        $kpi = [
            'total_today' => 0,
            'ongoing' => 0,
            'completed_today' => 0,
            'late' => 0,
            'missed' => 0,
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
                $kpi['late']++;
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

        // Format baris dari jadwal yang BELUM dibuka / BELUM absen
        foreach ($scheduleEntries as $scheduleEntry) {
            $scheduleDate = $scheduleEntry['date'];
            $scheduleDay = $scheduleEntry['day'];
            $scheduleComparisonTime = $scheduleEntry['comparison_time'];

            if ($scheduleDate === $today) {
                $kpi['total_today'] = count($scheduleEntry['schedules']);
            }

            foreach ($scheduleEntry['schedules'] as $sched) {
                // Jika sudah ada sesi pada tanggal yang dipilih, abaikan karena sudah masuk di atas
                $scheduleSessionKey = $sched->id . '_' . $scheduleDate;
                if ($scheduleSessionKeys->has($scheduleSessionKey)) {
                    continue;
                }

                $schedStart = Carbon::parse($scheduleDate . ' ' . $sched->start_time);
                $schedEnd = Carbon::parse($scheduleDate . ' ' . $sched->end_time);

                $statusKey = 'waiting';
                $statusLabel = 'Menunggu Jam Masuk';
                $statusBadgeClass = 'bg-slate-100 text-slate-700 border-slate-200';
                $isLive = false;

                if ($scheduleComparisonTime->greaterThan($schedEnd)) {
                    // Waktu jadwal sudah lewat dan guru tidak membuka sesi
                    $statusKey = 'missed';
                    $statusLabel = 'Tidak Absen Sama Sekali';
                    $statusBadgeClass = 'bg-rose-50 text-rose-700 border-rose-200';
                    if ($scheduleDate === $today) {
                        $kpi['missed']++;
                    }
                } elseif ($scheduleComparisonTime->greaterThanOrEqualTo($schedStart->copy()->subMinutes(15))) {
                    // Waktu sudah masuk (atau dalam toleransi), tapi belum scan
                    $statusKey = 'pending';
                    $statusLabel = $scheduleComparisonTime->greaterThan($schedStart->copy()->addMinutes(15))
                        ? 'Tidak Absen Sama Sekali'
                        : 'Belum Absen';
                    $statusBadgeClass = 'bg-amber-50 text-amber-700 border-amber-200';
                    $isLive = true;
                    if ($scheduleDate === $today && $scheduleComparisonTime->greaterThan($schedStart->copy()->addMinutes(15))) {
                        $kpi['missed']++;
                    }
                }

                $rows[] = [
                    'id' => 'sched_' . $sched->id . '_' . $scheduleDate,
                    'session_id' => null,
                    'type' => $scheduleDate === $today ? 'realtime' : 'historical',
                    'is_today' => $scheduleDate === $today,
                    'is_live' => $isLive,
                    'date' => $scheduleDate,
                    'date_formatted' => Carbon::parse($scheduleDate)->format('d/m/Y'),
                    'day' => $scheduleDay,
                    'teacher_name' => $sched->teacher?->user?->name ?? 'Guru',
                    'teacher_code' => $sched->teacher?->teacher_code ?? '-',
                    'class_name' => $sched->classRoom?->name ?? 'Kelas',
                    'class_room' => $sched->classRoom?->room ?? '-',
                    'subject_name' => $sched->subject?->name ?? 'Mata Pelajaran',
                    'schedule_time' => Carbon::parse($sched->start_time)->format('H:i') . ' - ' . Carbon::parse($sched->end_time)->format('H:i'),
                    'actual_start' => '-',
                    'actual_end' => '-',
                    'duration_text' => '-',
                    'is_late' => ($statusKey === 'missed' || ($statusKey === 'pending' && $scheduleComparisonTime->greaterThan($schedStart->copy()->addMinutes(15)))),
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

        $totalRows = count($rows);
        $lastPage = max(1, (int) ceil($totalRows / $perPage));
        $page = min($page, $lastPage);
        $pagedRows = array_slice($rows, ($page - 1) * $perPage, $perPage);

        return response()->json([
            'success' => true,
            'timestamp' => now()->format('H:i:s'),
            'date_now' => now()->format('d/m/Y'),
            'kpi' => $kpi,
            'total_rows' => $totalRows,
            'current_page' => $page,
            'per_page' => $perPage,
            'last_page' => $lastPage,
            'has_previous_page' => $page > 1,
            'has_next_page' => $page < $lastPage,
            'data' => $pagedRows,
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