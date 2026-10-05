<?php

namespace App\Http\Controllers;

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
        if (!Auth::check() || strtolower(Auth::user()->role) !== 'admin') {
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

        $days = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

        // Statistik ringkas untuk ditampilkan di badge
        $counts = [
            'siswa'          => User::whereRaw("LOWER(role) = 'siswa'")->count(),
            'guru'           => User::whereRaw("LOWER(role) = 'guru'")->count(),
            'kelas'          => ClassRoom::count(),
            'mata-pelajaran' => Subject::count(),
            'schedule'       => Schedule::where('is_active', true)->count(),
            'absensi'        => ClassSession::count(), // Rekap absensi guru = jumlah sesi mengajar
            'monitoring'     => ClassSession::count(),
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
                $headers = ['No', 'Nama Mata Pelajaran', 'Jumlah Jadwal'];
                $subjects = Subject::withCount(['schedules as schedules_count' => fn ($query) => $query->where('is_active', true)])
                    ->orderBy('name')
                    ->get();

                foreach ($subjects as $idx => $subj) {
                    $data[] = [
                        $idx + 1,
                        $subj->name,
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
                $status    = $request->input('status');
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
                if ($status && $status !== 'all') {
                    $query->where('status', $status);
                }
                if ($classId && $classId !== 'all') {
                    $query->whereHas('schedule', function ($q) use ($classId) {
                        $q->where('class_id', $classId);
                    });
                }

                $sessions = $query->limit(5000)->get();
                foreach ($sessions as $idx => $sess) {
                    $schedule   = $sess->schedule;
                    $hadirCount = $sess->attendances->where('status', 'hadir')->count();
                    $totalAbsen = $sess->attendances->count();

                    $data[] = [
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
                    ];
                }
                break;

            case 'monitoring':
                $headers = ['No', 'Tanggal Sesi', 'Jam Mulai', 'Jam Selesai', 'Nama Guru', 'Kode Guru', 'Kelas', 'Mata Pelajaran', 'Status Sesi', 'Siswa Hadir', 'Materi', 'Catatan'];
                $classId = $request->input('class_id');
                $status = $request->input('status');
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
        }

        return [$headers, $data];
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