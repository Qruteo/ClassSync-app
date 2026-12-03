<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\ClassRoom;
use App\Models\ClassSession;
use App\Models\Schedule;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminExportController extends Controller
{
    private function checkAdmin()
    {
        if (!Auth::check() || !in_array(strtolower(Auth::user()->role), ['admin', 'superadmin'], true)) {
            abort(403, 'Akses tidak diizinkan.');
        }
    }

    /**
     * Halaman Utama Export Data
     */
    public function index(Request $request)
    {
        $this->checkAdmin();

        $selectedType = $request->query('type', 'siswa');
        $classes = ClassRoom::orderBy('name')->get();
        $subjects = Subject::orderBy('name')->get();
        $teachers = Teacher::with('user')->get()->sortBy(function ($t) {
            return strtolower($t->user->name ?? '');
        });

        $days = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];
        $missedTeacherRows = [];
        $this->appendMissedTeacherRows(
            $missedTeacherRows,
            null,
            null,
            null
        );

        // Statistik ringkas untuk ditampilkan di badge
        $counts = [
            'siswa'          => User::whereRaw("LOWER(role) = 'siswa'")->count(),
            'guru'           => User::whereRaw("LOWER(role) = 'guru'")->count(),
            'kelas'          => ClassRoom::count(),
            'mata-pelajaran' => Subject::count(),
            'schedule'       => Schedule::where('is_active', true)->count(),
            'absensi'        => ClassSession::count() + count($missedTeacherRows),
            'absensi-siswa'   => ClassSession::count(),
        ];

        return view('auth.admin.export.index', compact(
            'selectedType',
            'classes',
            'subjects',
            'teachers',
            'days',
            'counts'
        ));
    }

    /**
     * Eksekusi Export Data Sesuai Pilihan & Filter
     */
    public function export(Request $request)
    {
        $this->checkAdmin();

        $type = $request->input('type', 'siswa');
        $format = strtolower($request->input('format', 'csv'));
        if (!in_array($format, ['csv', 'xlsx'])) {
            $format = 'csv';
        }

        $dateStamp = now()->format('Y-m-d_His');
        $filename = "export_{$type}_{$dateStamp}.{$format}";

        [$headers, $data] = $this->prepareData($type, $request);

        if ($format === 'xlsx') {
            return $this->exportXlsx($headers, $data, $filename);
        }

        return $this->exportCsv($headers, $data, $filename);
    }

    /**
     * Siapkan Header dan Data Rows berdasarkan Kategori & Filter
     */
    private function prepareData(string $type, Request $request): array
    {
        $headers = [];
        $data = [];

        switch ($type) {
            case 'siswa':
                $headers = ['No', 'NIS', 'Nama Siswa', 'Email', 'Kelas', 'Tanggal Dibuat'];
                $classId = $request->input('class_id');

                $query = User::whereRaw("LOWER(role) = 'siswa'")->with('classes')->orderBy('name');
                if ($classId && $classId !== 'all') {
                    $query->whereHas('classes', function ($q) use ($classId) {
                        $q->where('classes.id', $classId);
                    });
                }

                $users = $query->get();
                foreach ($users as $idx => $user) {
                    $kelasNames = $user->classes->pluck('name')->implode(', ');
                    $data[] = [
                        $idx + 1,
                        $user->nis ?? '-',
                        $user->name,
                        $user->email,
                        $kelasNames ?: '-',
                        $user->created_at ? $user->created_at->format('Y-m-d H:i') : '-',
                    ];
                }
                break;

            case 'guru':
                $headers = ['No', 'Kode Guru', 'Nama Guru', 'Email', 'Jumlah Jadwal', 'Tanggal Dibuat'];
                $teachers = Teacher::with([
                    'user',
                    'schedules' => fn ($query) => $query->where('is_active', true),
                ])->get()->sortBy(function ($t) {
                    return strtolower($t->user->name ?? '');
                });

                $idx = 1;
                foreach ($teachers as $teacher) {
                    $user = $teacher->user;
                    if (!$user) continue;

                    $data[] = [
                        $idx++,
                        $teacher->teacher_code ?? '-',
                        $user->name,
                        $user->email,
                        $teacher->schedules->count(),
                        $user->created_at ? $user->created_at->format('Y-m-d H:i') : '-',
                    ];
                }
                break;

            case 'kelas':
                $headers = ['No', 'Nama Kelas', 'Ruangan', 'Jumlah Siswa', 'Jumlah Jadwal', 'QR Token'];
                $classes = ClassRoom::withCount('students')
                    ->withCount(['schedules as schedules_count' => fn ($query) => $query->where('is_active', true)])
                    ->orderBy('name')
                    ->get();

                foreach ($classes as $idx => $cls) {
                    $data[] = [
                        $idx + 1,
                        $cls->name,
                        $cls->room ?? '-',
                        $cls->students_count,
                        $cls->schedules_count,
                        $cls->qr_token ?? '-',
                    ];
                }
                break;

            case 'mata-pelajaran':
                $headers = ['No', 'Nama Mata Pelajaran', 'Kode Mata Pelajaran', 'Jumlah Jadwal'];
                $subjects = Subject::withCount(['schedules as schedules_count' => fn ($query) => $query->where('is_active', true)])
                    ->orderBy('name')
                    ->get();

                foreach ($subjects as $idx => $subj) {
                    $data[] = [
                        $idx + 1,
                        $subj->name,
                        $subj->code ?? '-',
                        $subj->schedules_count,
                    ];
                }
                break;

            case 'schedule':
                $headers = ['No', 'Hari', 'Jam Mulai', 'Jam Selesai', 'Kelas', 'Ruangan', 'Mata Pelajaran', 'Guru Pengajar', 'Kode Guru'];
                $day = $request->input('day');
                $classId = $request->input('class_id');

                $query = Schedule::with(['classRoom', 'subject', 'teacher.user'])
                    ->where('is_active', true)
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
                    ->orderBy('start_time');

                if ($day && $day !== 'all') {
                    $query->where('day', $day);
                }
                if ($classId && $classId !== 'all') {
                    $query->where('class_id', $classId);
                }

                $schedules = $query->get();
                foreach ($schedules as $idx => $sch) {
                    $data[] = [
                        $idx + 1,
                        $sch->day,
                        $sch->start_time,
                        $sch->end_time,
                        $sch->classRoom?->name ?? '-',
                        $sch->classRoom?->room ?? '-',
                        $sch->subject?->name ?? '-',
                        $sch->teacher?->user?->name ?? '-',
                        $sch->teacher?->teacher_code ?? '-',
                    ];
                }
                break;

            case 'absensi':
                $headers = ['No', 'Tanggal', 'Hari', 'Jam Mulai (Jadwal)', 'Jam Selesai (Jadwal)', 'Jam Scan Masuk', 'Jam Selesai Aktual', 'Nama Guru', 'Kode Guru', 'Kelas', 'Ruangan', 'Mata Pelajaran', 'Status Sesi', 'Siswa Hadir', 'Total Siswa Absen', 'Materi', 'Catatan'];
                $classId   = $request->input('class_id');
                $status    = $request->input('status_absensi', 'all');
                $startDate = $request->input('start_date');
                $endDate   = $request->input('end_date');

                $query = ClassSession::with([
                    'schedule.classRoom',
                    'schedule.subject',
                    'teacher.user',
                    'attendances',
                ])->orderByDesc('session_date')->orderByDesc('start_time');

                if ($startDate) {
                    $query->whereDate('session_date', '>=', $startDate);
                }
                if ($endDate) {
                    $query->whereDate('session_date', '<=', $endDate);
                }
                if ($classId && $classId !== 'all') {
                    $query->whereHas('schedule', function ($q) use ($classId) {
                        $q->where('class_id', $classId);
                    });
                }

                $sessions = $query->get();
                foreach ($sessions as $sess) {
                    $schedule   = $sess->schedule;
                    $scheduleStart = $schedule && $sess->session_date
                        ? Carbon::parse($sess->session_date->format('Y-m-d') . ' ' . $schedule->start_time)
                        : null;
                    $actualStart = $sess->start_time && $sess->session_date
                        ? Carbon::parse($sess->session_date->format('Y-m-d') . ' ' . Carbon::parse($sess->start_time)->format('H:i:s'))
                        : null;
                    $isLate = $scheduleStart && $actualStart
                        && $actualStart->greaterThan($scheduleStart->copy()->addMinutes(15));
                    $sessionStatus = $isLate ? 'terlambat' : ($sess->status === 'ongoing' ? 'ongoing' : 'completed');

                    if ($status === 'missed' || ($status && $status !== 'all' && $sessionStatus !== $status)) {
                        continue;
                    }

                    $hadirCount = $sess->attendances->where('status', 'hadir')->count();
                    $totalAbsen = $sess->attendances->count();

                    $data[] = [
                        count($data) + 1,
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
                        strtoupper($sessionStatus),
                        $hadirCount,
                        $totalAbsen,
                        $sess->material ?? '-',
                        $sess->notes ?? '-',
                    ];
                }

                if (!$status || in_array($status, ['all', 'missed'], true)) {
                    $this->appendMissedTeacherRows(
                        $data,
                        $classId,
                        $startDate,
                        $endDate
                    );
                }
                break;

            case 'monitoring':
                $headers = ['No', 'Tanggal Sesi', 'Jam Mulai', 'Jam Selesai', 'Nama Guru', 'Kode Guru', 'Kelas', 'Mata Pelajaran', 'Status Sesi', 'Siswa Hadir', 'Materi', 'Catatan'];
                $classId = $request->input('class_id');
                $status = $request->input('status_monitoring', 'all');
                $startDate = $request->input('start_date');
                $endDate = $request->input('end_date');

                $query = ClassSession::with([
                    'schedule.classRoom',
                    'schedule.subject',
                    'teacher.user',
                    'attendances',
                ])->orderByDesc('session_date')->orderByDesc('start_time');

                if ($startDate) {
                    $query->whereDate('session_date', '>=', $startDate);
                }
                if ($endDate) {
                    $query->whereDate('session_date', '<=', $endDate);
                }
                if ($status && $status !== 'all') {
                    $query->where('status', $status);
                }
                if ($classId && $classId !== 'all') {
                    $query->whereHas('schedule', function ($q) use ($classId) {
                        $q->where('class_id', $classId);
                    });
                }

                $sessions = $query->limit(2000)->get();
                foreach ($sessions as $idx => $sess) {
                    $hadirCount = $sess->attendances->where('status', 'hadir')->count();
                    $totalAtt = $sess->attendances->count();

                    $data[] = [
                        $idx + 1,
                        $sess->session_date ? $sess->session_date->format('Y-m-d') : '-',
                        $sess->start_time ? $sess->start_time->format('H:i') : '-',
                        $sess->end_time ? $sess->end_time->format('H:i') : '-',
                        $sess->teacher?->user?->name ?? '-',
                        $sess->teacher?->teacher_code ?? '-',
                        $sess->schedule?->classRoom?->name ?? '-',
                        $sess->schedule?->subject?->name ?? '-',
                        strtoupper($sess->status ?? '-'),
                        "{$hadirCount} / {$totalAtt}",
                        $sess->material ?? '-',
                        $sess->notes ?? '-',
                    ];
                }
                break;

            case 'absensi-siswa':
                $headers = ['No', 'Tanggal', 'Kelas', 'Ruangan', 'Mata Pelajaran', 'Nama Guru', 'Nama Siswa', 'NIS', 'Status', 'Waktu Presensi', 'Catatan'];
                $classId = $request->input('class_id');
                $statusFilter = $request->input('student_status');
                $startDate = $request->input('start_date');
                $endDate = $request->input('end_date');

                $query = ClassSession::with([
                    'schedule.classRoom.students',
                    'schedule.subject',
                    'teacher.user',
                    'attendances',
                ])->orderByDesc('session_date')->orderByDesc('start_time');

                if ($startDate) {
                    $query->whereDate('session_date', '>=', $startDate);
                }
                if ($endDate) {
                    $query->whereDate('session_date', '<=', $endDate);
                }
                if ($classId && $classId !== 'all') {
                    $query->whereHas('schedule', fn ($q) => $q->where('class_id', $classId));
                }

                $rowNumber = 1;
                foreach ($query->limit(5000)->get() as $session) {
                    $schedule = $session->schedule;
                    $attendanceMap = $session->attendances->keyBy('student_id');

                    foreach ($schedule?->classRoom?->students ?? collect() as $student) {
                        $attendance = $attendanceMap->get($student->id);
                        $status = match ($attendance?->status) {
                            'present', 'hadir', null => 'hadir',
                            'late', 'terlambat' => 'terlambat',
                            'sakit' => 'sakit',
                            'izin' => 'izin',
                            'absent', 'alfa' => 'alfa',
                            default => 'hadir',
                        };

                        if ($statusFilter && $statusFilter !== 'all' && $status !== $statusFilter) {
                            continue;
                        }

                        $data[] = [
                            $rowNumber++,
                            $session->session_date?->format('Y-m-d') ?? '-',
                            $schedule?->classRoom?->name ?? '-',
                            $schedule?->classRoom?->room ?? '-',
                            $schedule?->subject?->name ?? '-',
                            $session->teacher?->user?->name ?? '-',
                            $student->name ?? '-',
                            $student->nis ?? '-',
                            ucfirst($status),
                            $attendance?->attendance_time?->format('H:i:s') ?? '-',
                            $attendance?->notes ?? '-',
                        ];
                    }
                }
                break;
        }

        return [$headers, $data];
    }

    /**
     * Tambahkan kejadian jadwal yang sudah berakhir tanpa sesi mengajar.
     */
    private function appendMissedTeacherRows(
        array &$data,
        ?string $classId,
        ?string $startDate,
        ?string $endDate
    ): void {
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
        $from = $startDate
            ? \Carbon\Carbon::parse($startDate)->startOfDay()
            : Schedule::min('created_at');
        $from = $from ? \Carbon\Carbon::parse($from)->startOfDay() : $today->copy();
        $to = $endDate
            ? \Carbon\Carbon::parse($endDate)->endOfDay()
            : $today->copy()->endOfDay();
        $to = $to->greaterThan($today->copy()->endOfDay())
            ? $today->copy()->endOfDay()
            : $to;

        if ($from->greaterThan($to)) {
            return;
        }

        $schedules = Schedule::with(['classRoom', 'subject', 'teacher.user'])
            ->when($classId && $classId !== 'all', function ($query) use ($classId) {
                $query->where('class_id', $classId);
            })
            ->get();

        $sessions = ClassSession::whereDate('session_date', '<=', $to->toDateString())
            ->get(['schedule_id', 'session_date'])
            ->mapWithKeys(function ($session) {
                return [
                    $session->schedule_id . '|' . $session->session_date->toDateString() => true,
                ];
            });

        $missedRows = [];
        foreach ($schedules as $schedule) {
            $scheduleStart = $schedule->created_at
                ? $schedule->created_at->copy()->startOfDay()
                : $from->copy();
            $periodStart = $from->greaterThan($scheduleStart) ? $from->copy() : $scheduleStart;

            for ($date = $periodStart->copy(); $date->lte($to); $date->addDay()) {
                $englishDay = $date->format('l');
                $indonesianDay = $dayMap[$englishDay] ?? $englishDay;
                if ($schedule->day !== $englishDay && $schedule->day !== $indonesianDay) {
                    continue;
                }

                $endAt = \Carbon\Carbon::parse($date->toDateString() . ' ' . $schedule->end_time);
                $key = $schedule->id . '|' . $date->toDateString();
                if ($endAt->greaterThan(now()) || $sessions->has($key)) {
                    continue;
                }

                $missedRows[] = [
                    $date->copy(),
                    $schedule,
                ];
            }
        }

        usort($missedRows, function (array $left, array $right): int {
            return $right[0]->timestamp <=> $left[0]->timestamp;
        });

        foreach ($missedRows as [$date, $schedule]) {
            $data[] = [
                count($data) + 1,
                $date->format('Y-m-d'),
                $schedule->day,
                $schedule->start_time ?? '-',
                $schedule->end_time ?? '-',
                '-',
                '-',
                $schedule->teacher?->user?->name ?? '-',
                $schedule->teacher?->teacher_code ?? '-',
                $schedule->classRoom?->name ?? '-',
                $schedule->classRoom?->room ?? '-',
                $schedule->subject?->name ?? '-',
                'TIDAK MASUK',
                0,
                0,
                '-',
                'Jadwal berakhir tanpa sesi mengajar.',
            ];
        }
    }

    /**
     * Stream Download dalam Format CSV (Kompatibel Excel & UTF-8)
     */
    private function exportCsv(array $headers, array $data, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $data) {
            $handle = fopen('php://output', 'w');

            // UTF-8 BOM agar Microsoft Excel langsung membaca karakter UTF-8 dengan benar
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            // Tulis baris header
            fputcsv($handle, $headers);

            // Tulis baris data
            foreach ($data as $row) {
                fputcsv($handle, $row);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    /**
     * Download dalam Format XLSX via PhpSpreadsheet
     */
    private function exportXlsx(array $headers, array $data, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $data) {
            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle('Data Export');

            // Header styling
            $colLetters = range('A', 'Z');
            $headerColCount = count($headers);

            foreach ($headers as $colIdx => $colName) {
                $cellCoordinate = ($colLetters[$colIdx] ?? 'A') . '1';
                $sheet->setCellValue($cellCoordinate, $colName);
            }

            $lastColLetter = $colLetters[min($headerColCount - 1, 25)] ?? 'A';
            $headerRange = "A1:{$lastColLetter}1";

            $sheet->getStyle($headerRange)->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
            $sheet->getStyle($headerRange)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('2563EB'); // Blue 600
            $sheet->getStyle($headerRange)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
            $sheet->getRowDimension(1)->setRowHeight(26);

            // Data rows
            $rowIndex = 2;
            foreach ($data as $row) {
                foreach ($row as $colIdx => $value) {
                    $cellCoordinate = ($colLetters[$colIdx] ?? 'A') . $rowIndex;
                    $sheet->setCellValue($cellCoordinate, (string)$value);
                }
                $rowIndex++;
            }

            // Auto-size columns
            for ($i = 0; $i < $headerColCount && $i < 26; $i++) {
                $sheet->getColumnDimension($colLetters[$i])->setAutoSize(true);
            }

            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }
}