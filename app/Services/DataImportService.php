<?php

namespace App\Services;

use App\Models\User;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\ClassRoom;
use App\Models\Subject;
use App\Models\Schedule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;

class DataImportService
{
    /**
     * Map sheet headers to normalized keys
     */
    private function normalizeHeader(string $header): string
    {
        $clean = strtolower(trim($header));
        $clean = preg_replace('/[^a-z0-9\_]+/', '_', $clean);
        $clean = trim($clean, '_');

        // Aliases
        $map = [
            'nama_lengkap' => 'nama',
            'nama_siswa' => 'nama',
            'nama_guru' => 'nama',
            'email_address' => 'email',
            'nomor_induk_siswa' => 'nis',
            'kode' => 'kode_guru',
            'nip' => 'kode_guru',
            'kode_pengajar' => 'kode_guru',
            'kelas_siswa' => 'kelas',
            'nama_kelas' => 'nama_kelas',
            'ruang' => 'ruangan',
            'room' => 'ruangan',
            'mata_pelajaran' => 'nama_mata_pelajaran',
            'mapel' => 'nama_mata_pelajaran',
            'nama_mapel' => 'nama_mata_pelajaran',
            'subject_code' => 'subject_code',
            'kode_mata_pelajaran' => 'subject_code',
            'kode_mapel' => 'subject_code',
            'jp1' => 'jp_1',
            'jp2' => 'jp_2',
            'jp3' => 'jp_3',
            'jp4' => 'jp_4',
            'jp5' => 'jp_5',
            'jp6' => 'jp_6',
            'jp7' => 'jp_7',
            'jp8' => 'jp_8',
            'jp9' => 'jp_9',
            'jp10' => 'jp_10',
            'jam_1' => 'jp_1',
            'jam_2' => 'jp_2',
            'jam_3' => 'jp_3',
            'jam_4' => 'jp_4',
            'jam_5' => 'jp_5',
            'jam_6' => 'jp_6',
            'jam_7' => 'jp_7',
            'jam_8' => 'jp_8',
            'jam_9' => 'jp_9',
            'jam_10' => 'jp_10',
        ];

        return $map[$clean] ?? $clean;
    }

    /**
     * Check if first column cell indicates a start time row
     */
    private function isStartTimeIdentifier(string $val): bool
    {
        $clean = strtolower(trim(preg_replace('/[^a-zA-Z0-9]/', '', $val)));
        return in_array($clean, [
            'jammulai', 'waktumulai', 'mulai', 'starttime', 'start', 'mulaijp', 'waktuawal', 'jamawal'
        ], true);
    }

    /**
     * Check if first column cell indicates an end time row
     */
    private function isEndTimeIdentifier(string $val): bool
    {
        $clean = strtolower(trim(preg_replace('/[^a-zA-Z0-9]/', '', $val)));
        return in_array($clean, [
            'jamselesai', 'waktuselesai', 'selesai', 'endtime', 'end', 'selesaijp', 'waktuakhir', 'jamakhir'
        ], true);
    }

    /**
     * Parse and normalize time value to HH:MM format
     */
    private function parseTimeValue($val): ?string
    {
        if ($val === null) {
            return null;
        }

        if ($val instanceof \DateTimeInterface) {
            return $val->format('H:i');
        }

        $str = trim((string)$val);
        if ($str === '' || $str === '-' || strtolower($str) === 'kosong') {
            return null;
        }

        // If numeric decimal from Excel (fraction of 24h day)
        if (is_numeric($str) && (float)$str >= 0 && (float)$str < 1) {
            $totalSeconds = (int) round((float)$str * 86400);
            $hours = (int) floor($totalSeconds / 3600);
            $minutes = (int) floor(($totalSeconds % 3600) / 60);
            return sprintf('%02d:%02d', $hours, $minutes);
        }

        // Replace dot with colon (Indonesian time format e.g. 07.00 -> 07:00)
        $normalized = str_replace('.', ':', $str);

        if (preg_match('/^(\d{1,2}):(\d{2})(?::(\d{2}))?$/', $normalized, $matches)) {
            $h = (int)$matches[1];
            $m = (int)$matches[2];
            if ($h >= 0 && $h <= 23 && $m >= 0 && $m <= 59) {
                return sprintf('%02d:%02d', $h, $m);
            }
        }

        $ts = strtotime($str);
        if ($ts !== false) {
            return date('H:i', $ts);
        }

        return null;
    }

    /**
     * Parse spreadsheet file into raw data rows
     */
    public function readSpreadsheet(string $filePath): array
    {
        if (!file_exists($filePath) || filesize($filePath) === 0) {
            return [];
        }

        try {
            $spreadsheet = IOFactory::load($filePath);
            $worksheet = $spreadsheet->getActiveSheet();
            $rows = $worksheet->toArray(null, true, true, true);
        } catch (\Throwable $e) {
            return [];
        }

        if (empty($rows)) {
            return [];
        }

        // Extract header
        $headerRow = array_shift($rows);
        $headers = [];
        foreach ($headerRow as $col => $val) {
            if ($val !== null && trim((string)$val) !== '') {
                $headers[$col] = $this->normalizeHeader((string)$val);
            }
        }

        $data = [];
        foreach ($rows as $rowIndex => $row) {
            $rowData = [];
            $hasValue = false;
            foreach ($headers as $col => $key) {
                $cellVal = isset($row[$col]) ? trim((string)$row[$col]) : '';
                if ($cellVal !== '') {
                    $hasValue = true;
                }
                $rowData[$key] = $cellVal;
            }
            if ($hasValue) {
                $rowData['_row_num'] = $rowIndex;
                $data[] = $rowData;
            }
        }

        return [
            'headers' => array_values($headers),
            'rows' => $data,
        ];
    }

    /**
     * Validate header columns for selected type
     */
    public function validateHeaders(string $type, array $headers): array
    {
        $errors = [];
        switch ($type) {
            case 'siswa':
                if (!in_array('nama', $headers)) $errors[] = "Kolom 'Nama' / 'nama_siswa' tidak ditemukan.";
                if (!in_array('email', $headers)) $errors[] = "Kolom 'Email' tidak ditemukan.";
                break;

            case 'guru':
                if (!in_array('nama', $headers)) $errors[] = "Kolom 'Nama' tidak ditemukan.";
                if (!in_array('email', $headers)) $errors[] = "Kolom 'Email' tidak ditemukan.";
                if (!in_array('kode_guru', $headers)) $errors[] = "Kolom 'Kode Guru' (misal kode 2 huruf) tidak ditemukan.";
                if (!in_array('subject_code', $headers)) $errors[] = "Kolom 'Kode Mata Pelajaran' wajib ada dan harus mengacu ke kode pada tabel mata pelajaran.";
                break;

            case 'kelas':
                if (!in_array('nama_kelas', $headers) && !in_array('kelas', $headers) && !in_array('nama', $headers)) {
                    $errors[] = "Kolom 'Nama Kelas' atau 'Kelas' tidak ditemukan.";
                }
                break;

            case 'mata-pelajaran':
                if (!in_array('nama_mata_pelajaran', $headers) && !in_array('nama', $headers)) {
                    $errors[] = "Kolom 'Nama Mata Pelajaran' atau 'Nama' tidak ditemukan.";
                }
                if (!in_array('subject_code', $headers)) {
                    $errors[] = "Kolom 'Kode Mata Pelajaran' wajib ada.";
                }
                break;

            case 'schedule':
                if (!in_array('kelas', $headers) && !in_array('nama_kelas', $headers)) {
                    $errors[] = "Kolom 'Kelas' (contoh: 10.A) tidak ditemukan.";
                }
                $hasJp = false;
                for ($i = 1; $i <= 10; $i++) {
                    if (in_array("jp_$i", $headers)) {
                        $hasJp = true;
                        break;
                    }
                }
                if (!$hasJp) {
                    $errors[] = "Minimal satu kolom Jam Pelajaran ('JP 1' s/d 'JP 10') harus ada di spreadsheet.";
                }
                break;

            default:
                $errors[] = "Jenis data tidak valid.";
        }

        return $errors;
    }

    /**
     * Parse & validate dataset with duplicate checks
     */
    public function parseAndValidate(string $filePath, string $type, array $options = []): array
    {
        $parsed = $this->readSpreadsheet($filePath);
        if (empty($parsed) || empty($parsed['headers'])) {
            return [
                'status' => 'error',
                'message' => 'File spreadsheet kosong (0 byte) atau tidak dapat dibaca. Silakan unduh template sample dan isi data terlebih dahulu.',
            ];
        }

        if (empty($parsed['rows'])) {
            return [
                'status' => 'error',
                'message' => 'File spreadsheet memiliki header tetapi tidak memiliki data baris untuk di-import.',
            ];
        }

        if (count($parsed['rows']) > 2500) {
            return [
                'status' => 'error',
                'message' => 'Jumlah baris file Excel melebihi batas maksimal (2.500 baris per file). Silakan bagi file Anda menjadi beberapa bagian.',
            ];
        }

        $headers = $parsed['headers'];
        $headerErrors = $this->validateHeaders($type, $headers);
        if (!empty($headerErrors)) {
            return [
                'status' => 'error',
                'message' => 'Format kolom header tidak sesuai: ' . implode(' ', $headerErrors),
            ];
        }

        $rows = $parsed['rows'];
        $processedRows = [];
        $summary = [
            'total' => count($rows),
            'valid' => 0,
            'duplicate' => 0,
            'invalid' => 0,
        ];

        // Unique tracking in file
        $seenKeys = [];

        // Pre-fetch reference data for validation
        $teachersMap = [];
        foreach (Teacher::with(['user', 'subject', 'codeSubjects'])->get() as $t) {
            foreach ($t->codes as $code) {
                $teachersMap[$code] = $t;
            }
        }
        $classesMap = ClassRoom::all()->keyBy(fn($c) => strtoupper(trim($c->name)));
        $existingUsersEmail = User::pluck('id', 'email')->mapWithKeys(fn($id, $e) => [strtolower(trim($e)) => $id])->all();
        $existingUsersNis = User::whereNotNull('nis')->pluck('id', 'nis')->mapWithKeys(fn($id, $n) => [strtoupper(trim($n)) => $id])->all();
        $existingSubjects = Subject::pluck('id', 'name')->mapWithKeys(fn($id, $n) => [strtoupper(trim($n)) => $id])->all();
        $existingSubjectCodes = Subject::whereNotNull('code')
            ->pluck('id', 'code')
            ->mapWithKeys(fn ($id, $code) => [strtoupper(trim($code)) => $id])
            ->all();
        $subjectIds = Subject::pluck('name', 'id')->all();
        $subjectCodes = Subject::pluck('id', 'code')
            ->mapWithKeys(fn ($id, $code) => [strtoupper(trim($code)) => $id])
            ->all();
        $subjectNamesById = Subject::pluck('name', 'id')->all();

        // Schedule day & timeslot configuration
        $day = $options['day'] ?? 'Senin';
        $extractedTimeSlots = [];

        if ($type === 'schedule') {
            $startTimeRow = null;
            $endTimeRow = null;
            $startTimeIdx = null;
            $endTimeIdx = null;

            foreach ($rows as $idx => $r) {
                $firstCol = trim((string)($r['kelas'] ?? $r['nama_kelas'] ?? ''));
                if ($startTimeRow === null && $this->isStartTimeIdentifier($firstCol)) {
                    $startTimeRow = $r;
                    $startTimeIdx = $idx;
                } elseif ($endTimeRow === null && $this->isEndTimeIdentifier($firstCol)) {
                    $endTimeRow = $r;
                    $endTimeIdx = $idx;
                }
            }

            // Fallback: If not found by keyword, check if the first 2 rows have time values
            if (($startTimeRow === null || $endTimeRow === null) && count($rows) >= 2) {
                $row0HasTime = $this->parseTimeValue($rows[0]['jp_1'] ?? $rows[0]['jp1'] ?? null) !== null;
                $row1HasTime = $this->parseTimeValue($rows[1]['jp_1'] ?? $rows[1]['jp1'] ?? null) !== null;
                if ($row0HasTime && $row1HasTime) {
                    if ($startTimeRow === null) {
                        $startTimeRow = $rows[0];
                        $startTimeIdx = 0;
                    }
                    if ($endTimeRow === null) {
                        $endTimeRow = $rows[1];
                        $endTimeIdx = 1;
                    }
                }
            }

            if ($startTimeRow === null && $endTimeRow === null) {
                return [
                    'status' => 'error',
                    'message' => "Spreadsheet jadwal harus menyertakan baris 'jam_mulai' (waktu mulai tiap JP) dan baris 'jam_selesai' (waktu selesai tiap JP). Silakan unduh template sample terbaru untuk panduan format.",
                ];
            }

            if ($startTimeRow === null) {
                return [
                    'status' => 'error',
                    'message' => "Baris 'jam_mulai' (waktu mulai tiap JP) tidak ditemukan pada spreadsheet jadwal.",
                ];
            }

            if ($endTimeRow === null) {
                return [
                    'status' => 'error',
                    'message' => "Baris 'jam_selesai' (waktu selesai tiap JP) tidak ditemukan pada spreadsheet jadwal.",
                ];
            }

            // Parse time for each JP column
            $timeSlotErrors = [];
            for ($jp = 1; $jp <= 10; $jp++) {
                $colKey = "jp_$jp";
                if (!in_array($colKey, $headers) && !in_array("jp$jp", $headers)) {
                    continue;
                }

                $sVal = $this->parseTimeValue($startTimeRow[$colKey] ?? $startTimeRow["jp$jp"] ?? null);
                $eVal = $this->parseTimeValue($endTimeRow[$colKey] ?? $endTimeRow["jp$jp"] ?? null);

                if ($sVal && $eVal) {
                    if ($sVal >= $eVal) {
                        $timeSlotErrors[] = "JP $jp: Jam mulai ($sVal) harus lebih awal dari jam selesai ($eVal).";
                    } else {
                        $extractedTimeSlots[$jp] = [
                            'jp' => $jp,
                            'start' => $sVal,
                            'end' => $eVal,
                            'label' => "JP $jp ($sVal - $eVal)",
                        ];
                    }
                } elseif ($sVal && !$eVal) {
                    $timeSlotErrors[] = "JP $jp: Jam mulai diisi ($sVal) tetapi jam selesai kosong.";
                } elseif (!$sVal && $eVal) {
                    $timeSlotErrors[] = "JP $jp: Jam selesai diisi ($eVal) tetapi jam mulai kosong.";
                }
            }

            if (!empty($timeSlotErrors)) {
                return [
                    'status' => 'error',
                    'message' => 'Format waktu jam pelajaran pada file Excel tidak valid: ' . implode(' ', $timeSlotErrors),
                ];
            }

            if (empty($extractedTimeSlots)) {
                return [
                    'status' => 'error',
                    'message' => "Tidak ditemukan waktu JP yang valid pada baris 'jam_mulai' dan 'jam_selesai'. Pastikan waktu diisi dalam format jam valid (contoh: 07:00).",
                ];
            }

            // Exclude the time rows from class data rows
            $timeRowIndices = array_filter([$startTimeIdx, $endTimeIdx], fn($idx) => $idx !== null);
            $filteredRows = [];
            foreach ($rows as $idx => $r) {
                if (in_array($idx, $timeRowIndices, true)) {
                    continue;
                }
                $filteredRows[] = $r;
            }
            $rows = $filteredRows;

            if (empty($rows)) {
                return [
                    'status' => 'error',
                    'message' => "File spreadsheet hanya berisi baris waktu ('jam_mulai' dan 'jam_selesai'), tidak ada data baris kelas/jadwal untuk di-import.",
                ];
            }

            $summary['total'] = count($rows);
        }

        foreach ($rows as $index => $row) {
            $rowNum = $row['_row_num'] ?? ($index + 2);
            $errors = [];
            $isDuplicate = false;
            $dupReason = '';
            $rowData = [];

            if ($type === 'siswa') {
                $nama = trim($row['nama'] ?? '');
                $email = strtolower(trim($row['email'] ?? ''));
                $nis = strtoupper(trim($row['nis'] ?? ''));
                $kelasStr = trim($row['kelas'] ?? $row['nama_kelas'] ?? '');
                $password = trim($row['password'] ?? '');

                if (empty($nama)) $errors[] = "Nama tidak boleh kosong.";
                if (empty($email)) {
                    $errors[] = "Email tidak boleh kosong.";
                } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $errors[] = "Format email tidak valid ($email).";
                }

                // Check file duplicate
                if (!empty($email) && isset($seenKeys['email'][$email])) {
                    $isDuplicate = true;
                    $dupReason = "Email '$email' duplikat di dalam file.";
                } else {
                    $seenKeys['email'][$email] = true;
                }

                // Check DB duplicate
                if (!$isDuplicate && !empty($email) && isset($existingUsersEmail[$email])) {
                    $isDuplicate = true;
                    $dupReason = "Email '$email' sudah terdaftar di database.";
                }
                if (!$isDuplicate && !empty($nis) && isset($existingUsersNis[$nis])) {
                    $isDuplicate = true;
                    $dupReason = "NIS '$nis' sudah terdaftar di database.";
                }

                if (!$isDuplicate && $password === '') {
                    $errors[] = 'Password wajib diisi untuk akun baru.';
                } elseif (!$isDuplicate && mb_strlen($password) < 8) {
                    $errors[] = 'Password akun baru minimal 8 karakter.';
                }

                $rowData = [
                    'row_num' => $rowNum,
                    'nama' => $nama,
                    'email' => $email,
                    'nis' => $nis,
                    'kelas' => $kelasStr,
                    'password' => $password,
                ];

            } elseif ($type === 'guru') {
                $nama = trim($row['nama'] ?? '');
                $email = strtolower(trim($row['email'] ?? ''));
                $kodeGuruRaw = trim($row['kode_guru'] ?? '');
                $subjectCodeRaw = trim($row['subject_code'] ?? '');
                $password = trim($row['password'] ?? '');

                if (empty($nama)) $errors[] = "Nama tidak boleh kosong.";
                if (empty($email)) {
                    $errors[] = "Email tidak boleh kosong.";
                } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $errors[] = "Format email tidak valid ($email).";
                }

                $inputCodes = [];
                if (empty($kodeGuruRaw)) {
                    $errors[] = "Kode guru tidak boleh kosong.";
                } else {
                    $parts = preg_split('/[\s,\/]+/', $kodeGuruRaw, -1, PREG_SPLIT_NO_EMPTY);
                    $inputCodes = array_values(array_unique(array_map('strtoupper', $parts)));
                    if (empty($inputCodes)) {
                        $errors[] = "Kode guru tidak valid.";
                    }
                }

                $inputSubjectCodes = $subjectCodeRaw === ''
                    ? []
                    : array_map('strtoupper', preg_split('/[\s,\/]+/', $subjectCodeRaw, -1, PREG_SPLIT_NO_EMPTY));
                $inputSubjectIds = [];
                foreach ($inputSubjectCodes as $subjectCode) {
                    if (!isset($subjectCodes[$subjectCode])) {
                        $errors[] = "Kode mata pelajaran '$subjectCode' tidak ditemukan pada tabel mata pelajaran.";
                    } else {
                        $inputSubjectIds[] = $subjectCodes[$subjectCode];
                    }
                }
                if (count($inputSubjectIds) > 1 && count($inputSubjectIds) !== count($inputCodes)) {
                    $errors[] = 'Jumlah kode mata pelajaran harus sama dengan jumlah kode guru, atau isi satu kode untuk semua kode guru.';
                }
                if (count($inputSubjectIds) === 1 && count($inputCodes) > 1) {
                    $inputSubjectIds = array_fill(0, count($inputCodes), $inputSubjectIds[0]);
                }
                if (count($inputSubjectIds) === count($inputCodes)) {
                    $codeSubjects = array_map(
                        fn (string $code, int $index) => [
                            'code' => $code,
                            'subject_id' => $inputSubjectIds[$index],
                        ],
                        $inputCodes,
                        array_keys($inputCodes)
                    );
                } else {
                    $codeSubjects = [];
                }
                $codeSubjects = array_map(function (array $pair) use ($inputSubjectCodes, $inputSubjectIds, $subjectNamesById): array {
                    $pair['subject_code'] = $inputSubjectCodes[array_search($pair['subject_id'], $inputSubjectIds, true)] ?? '-';
                    $pair['subject_name'] = $subjectNamesById[$pair['subject_id']] ?? '-';
                    return $pair;
                }, $codeSubjects);
                if (empty($inputSubjectIds)) {
                    $errors[] = 'Kode mata pelajaran wajib diisi untuk setiap kode guru.';
                }
                if (count(array_unique($inputSubjectIds)) !== count($inputSubjectIds)) {
                    $errors[] = 'Setiap mata pelajaran hanya boleh dipasangkan dengan satu kode pada data guru ini.';
                }

                // ── Duplicate / conflict checks ─────────────────────────────
                // Step 1: code already seen in THIS file?
                foreach ($inputCodes as $c) {
                    if (isset($seenKeys['kode'][$c])) {
                        $isDuplicate = true;
                        $dupReason = "Kode guru '$c' duplikat di dalam file.";
                        break;
                    }
                }
                if (!$isDuplicate) {
                    foreach ($inputCodes as $c) {
                        $seenKeys['kode'][$c] = true;
                    }
                }

                // Step 2: find the existing DB teacher that owns this email (if any)
                $existingTeacherRecord = null;
                if (!$isDuplicate && !empty($email)) {
                    // Look through teachersMap values (may share same Teacher instance)
                    foreach ($teachersMap as $mapCode => $t) {
                        if ($t->user && strtolower(trim($t->user->email)) === $email) {
                            $existingTeacherRecord = $t;
                            break;
                        }
                    }

                    // Email exists but belongs to a non-teacher user?
                    if ($existingTeacherRecord === null && isset($existingUsersEmail[$email])) {
                        $isDuplicate = true;
                        $dupReason = "Email '$email' sudah terdaftar sebagai pengguna lain (bukan guru).";
                    }
                }

                // Step 3: check each input code – does it already belong to a DIFFERENT teacher?
                if (!$isDuplicate) {
                    foreach ($inputCodes as $c) {
                        if (isset($teachersMap[$c])) {
                            $ownerTeacher = $teachersMap[$c];
                            // Same teacher → fine (existing code, will be kept/updated)
                            if ($existingTeacherRecord && $ownerTeacher->id === $existingTeacherRecord->id) {
                                continue;
                            }
                            $isDuplicate = true;
                            $dupReason = "Kode guru '$c' sudah digunakan oleh guru lain (" . ($ownerTeacher->user->name ?? 'Guru lain') . ").";
                            break;
                        }
                    }
                }

                // Step 4: same email matches existing teacher → only flag as duplicate
                //         when all code-to-subject mappings are unchanged.
                $isUpdate = false;
                if (!$isDuplicate && $existingTeacherRecord) {
                    $existingCodeSubjects = $existingTeacherRecord->codeSubjects
                        ->mapWithKeys(fn ($pair) => [$pair->code => (int) $pair->subject_id])
                        ->all();
                    $inputCodeSubjects = collect($codeSubjects)
                        ->mapWithKeys(fn (array $pair) => [$pair['code'] => (int) $pair['subject_id']])
                        ->all();
                    ksort($existingCodeSubjects);
                    ksort($inputCodeSubjects);

                    if ($inputCodeSubjects === $existingCodeSubjects) {
                        $isDuplicate = true;
                        $dupReason = "Email '$email' dengan pasangan kode dan mata pelajaran yang sama sudah ada di database.";
                    } else {
                        $isUpdate = true;
                        $isDuplicate = true;
                        $dupReason = "Data guru '$email' sudah ada dan akan diperbarui hanya jika strategi Update dipilih.";
                    }
                }

                if (!$isDuplicate && $password === '') {
                    $errors[] = 'Password wajib diisi untuk akun baru.';
                } elseif (!$isDuplicate && mb_strlen($password) < 8) {
                    $errors[] = 'Password akun baru minimal 8 karakter.';
                }
                // ────────────────────────────────────────────────────────────

                $formattedKodeGuru = implode(', ', $inputCodes);

                $rowData = [
                    'row_num'      => $rowNum,
                    'nama'         => $nama,
                    'email'        => $email,
                    'kode_guru'    => $formattedKodeGuru,
                    'codes'        => $inputCodes,
                    'code_subjects' => $codeSubjects,
                    'is_update'    => $isUpdate,   // true → same teacher, new/changed codes
                    'subject_code' => $inputSubjectCodes[0] ?? null,
                    'subject_name' => implode(', ', array_unique(array_map(
                        fn (int $id) => $subjectNamesById[$id] ?? '-',
                        $inputSubjectIds
                    ))),
                    'password'     => $password,
                ];

            } elseif ($type === 'kelas') {
                $namaKelas = trim($row['nama_kelas'] ?? $row['kelas'] ?? $row['nama'] ?? '');
                $ruangan = trim($row['ruangan'] ?? $row['room'] ?? '');

                if (empty($namaKelas)) $errors[] = "Nama kelas tidak boleh kosong.";

                $key = strtoupper($namaKelas);
                if (isset($seenKeys['kelas'][$key])) {
                    $isDuplicate = true;
                    $dupReason = "Kelas '$namaKelas' duplikat di dalam file.";
                } else {
                    $seenKeys['kelas'][$key] = true;
                }

                if (!$isDuplicate && isset($classesMap[$key])) {
                    $isDuplicate = true;
                    $dupReason = "Kelas '$namaKelas' sudah ada di database.";
                }

                $rowData = [
                    'row_num' => $rowNum,
                    'nama_kelas' => $namaKelas,
                    'ruangan' => $ruangan,
                ];

            } elseif ($type === 'mata-pelajaran') {
                $namaMapel = trim($row['nama_mata_pelajaran'] ?? $row['nama'] ?? '');
                $subjectCode = strtoupper(trim($row['subject_code'] ?? ''));

                if (empty($namaMapel)) $errors[] = "Nama mata pelajaran tidak boleh kosong.";
                if (empty($subjectCode)) $errors[] = "Kode mata pelajaran tidak boleh kosong.";
                if ($subjectCode !== '' && !preg_match('/^[A-Z0-9_-]+$/', $subjectCode)) {
                    $errors[] = "Kode mata pelajaran '$subjectCode' hanya boleh berisi huruf, angka, tanda hubung, atau garis bawah.";
                }

                $key = strtoupper($namaMapel);
                if (isset($seenKeys['mapel'][$key])) {
                    $isDuplicate = true;
                    $dupReason = "Mata pelajaran '$namaMapel' duplikat di dalam file.";
                } else {
                    $seenKeys['mapel'][$key] = true;
                }

                if (!$isDuplicate && isset($existingSubjects[$key])) {
                    $isDuplicate = true;
                    $dupReason = "Mata pelajaran '$namaMapel' sudah ada di database.";
                }
                if (!$isDuplicate && isset($existingSubjectCodes[$subjectCode])) {
                    $isDuplicate = true;
                    $dupReason = "Kode mata pelajaran '$subjectCode' sudah digunakan di database.";
                }
                if (!$isDuplicate && isset($seenKeys['subject_code'][$subjectCode])) {
                    $isDuplicate = true;
                    $dupReason = "Kode mata pelajaran '$subjectCode' duplikat di dalam file.";
                } elseif ($subjectCode !== '') {
                    $seenKeys['subject_code'][$subjectCode] = true;
                }

                $rowData = [
                    'row_num' => $rowNum,
                    'nama_mata_pelajaran' => $namaMapel,
                    'subject_code' => $subjectCode,
                ];

            } elseif ($type === 'schedule') {
                $kelasStr = trim($row['kelas'] ?? $row['nama_kelas'] ?? '');
                if (empty($kelasStr)) {
                    $errors[] = "Kolom Kelas tidak boleh kosong.";
                }

                $classObj = $classesMap[strtoupper($kelasStr)] ?? null;

                $slots = [];
                for ($jp = 1; $jp <= 10; $jp++) {
                    $code = strtoupper(trim($row["jp_$jp"] ?? $row["jp$jp"] ?? ''));
                    if ($code !== '' && $code !== '-' && $code !== 'KOSONG') {
                        if (!isset($teachersMap[$code])) {
                            $errors[] = "JP $jp: Kode guru '$code' tidak ditemukan di database.";
                        } elseif (!isset($extractedTimeSlots[$jp])) {
                            $errors[] = "JP $jp: Terisi kode guru '$code' tetapi waktu JP $jp belum ditentukan pada baris jam_mulai & jam_selesai.";
                        } else {
                            $teacher = $teachersMap[$code];
                            $timeInfo = $extractedTimeSlots[$jp];
                            $subjectId = $teacher->subjectIdForCode($code);

                            if (!$subjectId) {
                                $errors[] = "JP $jp: Kode guru '$code' belum dipasangkan dengan mata pelajaran.";
                                continue;
                            }

                            $slot = [
                                'jp' => $jp,
                                'jp_end' => $jp,
                                'kode_guru' => $code,
                                'teacher_id' => $teacher->id,
                                'teacher_name' => $teacher->user->name ?? $code,
                                'subject_id' => $subjectId,
                                'subject_name' => $subjectIds[$subjectId] ?? '-',
                                'start_time' => $timeInfo['start'],
                                'end_time' => $timeInfo['end'],
                            ];

                            $previousSlotIndex = array_key_last($slots);
                            if (
                                $previousSlotIndex !== null
                                && $slots[$previousSlotIndex]['teacher_id'] === $slot['teacher_id']
                                && $slots[$previousSlotIndex]['subject_id'] === $slot['subject_id']
                                && $slots[$previousSlotIndex]['end_time'] === $slot['start_time']
                            ) {
                                $slots[$previousSlotIndex]['end_time'] = $slot['end_time'];
                                $slots[$previousSlotIndex]['jp_end'] = $slot['jp'];
                            } else {
                                $slots[] = $slot;
                            }
                        }
                    }
                }

                if (empty($slots) && empty($errors)) {
                    $errors[] = "Semua JP (1-10) kosong pada baris ini.";
                }

                // Check file duplicate for same class
                $classKey = strtoupper($kelasStr);
                if (isset($seenKeys['schedule_class'][$classKey])) {
                    $isDuplicate = true;
                    $dupReason = "Kelas '$kelasStr' duplikat di dalam file spreadsheet.";
                } else {
                    $seenKeys['schedule_class'][$classKey] = true;
                }

                // Check DB duplicate schedule for class & day
                if (!$isDuplicate && $classObj) {
                    $hasDbSched = Schedule::where('class_id', $classObj->id)
                        ->where('day', $day)
                        ->where('is_active', true)
                        ->exists();
                    if ($hasDbSched) {
                        $isDuplicate = true;
                        $dupReason = "Jadwal untuk kelas '{$classObj->name}' pada hari $day sudah ada di database.";
                    }
                }

                $rowData = [
                    'row_num' => $rowNum,
                    'kelas' => $kelasStr,
                    'class_id' => $classObj?->id,
                    'day' => $day,
                    'slots' => $slots,
                ];
            }

            // Determine status
            if (!empty($errors)) {
                $status = 'invalid';
                $summary['invalid']++;
            } elseif ($isDuplicate) {
                $status = 'duplicate';
                $summary['duplicate']++;
            } else {
                $status = 'valid';
                $summary['valid']++;
            }

            $processedRows[] = [
                'row_num' => $rowNum,
                'status' => $status,
                'dup_reason' => $dupReason,
                'errors' => $errors,
                'data' => $rowData,
            ];
        }

        return [
            'status' => 'success',
            'type' => $type,
            'options' => $options,
            'time_slots' => array_values($extractedTimeSlots),
            'summary' => $summary,
            'rows' => $processedRows,
        ];
    }

    /**
     * Generate JP Time Slots
     */
    public function generateTimeSlots(string $startTime = '07:00', string $mode = 'biasa_40'): array
    {
        $duration = ($mode === 'insidentil_30') ? 30 : 40;
        $slots = [];
        $current = strtotime($startTime) ?: strtotime('07:00');

        for ($i = 1; $i <= 10; $i++) {
            $startStr = date('H:i', $current);
            $endTimestamp = $current + ($duration * 60);
            $endStr = date('H:i', $endTimestamp);

            $slots[] = [
                'jp' => $i,
                'start' => $startStr,
                'end' => $endStr,
                'label' => "JP $i ($startStr - $endStr)",
            ];

            $current = $endTimestamp;
        }

        return $slots;
    }

    /**
     * Execute Database Transaction
     */
    public function executeImport(array $batch, string $duplicateStrategy = 'skip'): array
    {
        $type = $batch['type'];
        $rows = $batch['rows'];
        $options = $batch['options'] ?? [];

        $report = [
            'inserted' => 0,
            'updated' => 0,
            'skipped' => 0,
            'failed' => 0,
            'details' => [],
        ];

        DB::beginTransaction();

        try {
            $defaultSubject = $type === 'schedule'
                ? Subject::firstOrCreate(['name' => 'Umum'])
                : null;

            foreach ($rows as $item) {
                $status = $item['status'];
                $data = $item['data'];
                $rowNum = $item['row_num'];

                if ($status === 'invalid') {
                    $report['failed']++;
                    $report['details'][] = "Baris $rowNum: Gagal karena data tidak valid (" . implode(', ', $item['errors']) . ")";
                    continue;
                }

                if ($status === 'duplicate' && $duplicateStrategy === 'skip') {
                    $report['skipped']++;
                    $report['details'][] = "Baris $rowNum: Dilewati (duplikat).";
                    continue;
                }

                if ($type === 'siswa') {
                    $email = $data['email'];
                    $user = User::where('email', $email)->first();

                    if (!$user && !empty($data['nis'])) {
                        $user = User::where('nis', $data['nis'])->first();
                    }

                    if ($user) {
                        if ($duplicateStrategy === 'update') {
                            $user->name = $data['nama'];
                            if (!empty($data['nis'])) $user->nis = $data['nis'];
                            if (!empty($data['password'])) $user->password = bcrypt($data['password']);
                            $user->save();

                            if (!empty($data['nis'])) {
                                Student::updateOrCreate(['user_id' => $user->id], ['nis' => $data['nis']]);
                            }

                            if (!empty($data['kelas'])) {
                                $classObj = ClassRoom::firstOrCreate(
                                    ['name' => $data['kelas']],
                                    ['qr_token' => (string) Str::uuid()]
                                );
                                $user->classes()->sync([$classObj->id]);
                            }
                            $report['updated']++;
                        } else {
                            $report['skipped']++;
                        }
                    } else {
                        $user = User::create([
                            'name' => $data['nama'],
                            'email' => $email,
                            'nis' => $data['nis'] ?: null,
                            'password' => bcrypt($data['password']),
                            'role' => 'siswa',
                        ]);

                        if (!empty($data['nis'])) {
                            Student::updateOrCreate(['user_id' => $user->id], ['nis' => $data['nis']]);
                        }

                        if (!empty($data['kelas'])) {
                            $classObj = ClassRoom::firstOrCreate(
                                ['name' => $data['kelas']],
                                ['qr_token' => (string) Str::uuid()]
                            );
                            $user->classes()->sync([$classObj->id]);
                        }
                        $report['inserted']++;
                    }

                } elseif ($type === 'guru') {
                    $email    = $data['email'];
                    $kodeGuru = $data['kode_guru'];
                    $isUpdate = $data['is_update'] ?? false;

                    // Locate existing user by email (primary key for guru lookup)
                    $user = User::where('email', $email)->first();

                    // Fallback: find by code (handles edge cases from older records)
                    if (!$user) {
                        $inputCodes = $data['codes'] ?? preg_split('/[\s,\/]+/', $kodeGuru, -1, PREG_SPLIT_NO_EMPTY);
                        foreach (Teacher::with('user')->get() as $t) {
                            foreach ($inputCodes as $c) {
                                if ($t->hasCode($c)) {
                                    $user = $t->user;
                                    break 2;
                                }
                            }
                        }
                    }

                    // Rows with is_update=true are valid updates (new/changed codes)
                    // → execute update regardless of duplicateStrategy
                    $shouldUpdate = ($isUpdate || $duplicateStrategy === 'update');

                    if ($user) {
                        if ($shouldUpdate) {
                            $user->name  = $data['nama'];
                            $user->email = $email;
                            if (!empty($data['password'])) $user->password = bcrypt($data['password']);
                            $user->save();

                            $teacher = $user->teacher;
                            if ($teacher) {
                                $teacher->syncCodeSubjects($data['code_subjects']);
                            } else {
                                $teacher = Teacher::create([
                                    'user_id'      => $user->id,
                                    'teacher_code' => '',
                                ]);
                                $teacher->syncCodeSubjects($data['code_subjects']);
                            }
                            $report['updated']++;
                        } else {
                            $report['skipped']++;
                        }
                    } else {
                        $user = User::create([
                            'name' => $data['nama'],
                            'email' => $email,
                            'password' => bcrypt($data['password']),
                            'role' => 'guru',
                        ]);

                        $teacher = Teacher::create([
                            'user_id' => $user->id,
                            'teacher_code' => '',
                        ]);
                        $teacher->syncCodeSubjects($data['code_subjects']);
                        $report['inserted']++;
                    }

                } elseif ($type === 'kelas') {
                    $namaKelas = $data['nama_kelas'];
                    $classObj = ClassRoom::where('name', $namaKelas)->first();

                    if ($classObj) {
                        if ($duplicateStrategy === 'update') {
                            $classObj->update(['room' => $data['ruangan'] ?: null]);
                            $report['updated']++;
                        } else {
                            $report['skipped']++;
                        }
                    } else {
                        ClassRoom::create([
                            'name' => $namaKelas,
                            'room' => $data['ruangan'] ?: null,
                            'qr_token' => (string) Str::uuid(),
                        ]);
                        $report['inserted']++;
                    }

                } elseif ($type === 'mata-pelajaran') {
                    $namaMapel = $data['nama_mata_pelajaran'];
                    $subjectCode = $data['subject_code'];
                    $subject = Subject::where('name', $namaMapel)
                        ->orWhere('code', $subjectCode)
                        ->first();

                    if ($subject) {
                        if ($duplicateStrategy === 'update') {
                            $subject->update([
                                'name' => $namaMapel,
                                'code' => $subjectCode,
                            ]);
                            $report['updated']++;
                        } else {
                            $report['skipped']++;
                        }
                    } else {
                        Subject::create([
                            'name' => $namaMapel,
                            'code' => $subjectCode,
                        ]);
                        $report['inserted']++;
                    }

                } elseif ($type === 'schedule') {
                    $kelasStr = $data['kelas'];
                    $day = $data['day'];
                    $classObj = ClassRoom::firstOrCreate(
                        ['name' => $kelasStr],
                        ['qr_token' => (string) Str::uuid()]
                    );

                    $existingSchedules = Schedule::where('class_id', $classObj->id)
                        ->where('day', $day)
                        ->where('is_active', true);
                    $hasExisting = (clone $existingSchedules)->exists();

                    if ($duplicateStrategy === 'update') {
                        $existingSchedules->update(['is_active' => false]);
                        Schedule::where('class_id', $classObj->id)
                            ->where('day', $day)
                            ->whereDoesntHave('classSessions')
                            ->delete();
                    }

                    $addedCount = 0;
                    foreach ($data['slots'] as $slot) {
                        Schedule::create([
                            'class_id' => $classObj->id,
                            'teacher_id' => $slot['teacher_id'],
                            'subject_id' => $slot['subject_id'] ?? $defaultSubject->id,
                            'day' => $day,
                            'start_time' => $slot['start_time'],
                            'end_time' => $slot['end_time'],
                            'is_active' => true,
                        ]);
                        $addedCount++;
                    }

                    if ($addedCount > 0) {
                        if ($hasExisting && $duplicateStrategy === 'update') {
                            $report['updated']++;
                        } else {
                            $report['inserted']++;
                        }
                    }
                }
            }

            DB::commit();
            return [
                'status' => 'success',
                'report' => $report,
            ];

        } catch (\Throwable $e) {
            DB::rollBack();
            return [
                'status' => 'error',
                'message' => 'Terjadi kesalahan saat memproses data ke database: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Generate Sample Template CSV
     */
    public function generateTemplate(string $type): string
    {
        $csv = "\xEF\xBB\xBF"; // UTF-8 BOM

        switch ($type) {
            case 'siswa':
                $csv .= "nama,email,nis,kelas,password\n";
                $csv .= "Budi Santoso,budi@classsync.sch.id,1001,10.A,password123\n";
                $csv .= "Siti Aminah,siti@classsync.sch.id,1002,10.A,password123\n";
                $csv .= "Rizky Pratama,rizky@classsync.sch.id,1003,10.B,password123\n";
                break;

            case 'guru':
                $sampleSubjectCodes = Subject::whereNotNull('code')->orderBy('id')->limit(2)->pluck('code')->values();
                $subjectCodeOne = $sampleSubjectCodes->get(0, 'MTK');
                $subjectCodeTwo = $sampleSubjectCodes->get(1, 'IPA');
                $sampleCodes = $subjectCodeTwo !== '' ? '"AD, AD1"' : 'AD';
                $sampleMappedSubjects = $subjectCodeTwo !== '' ? "\"{$subjectCodeOne}, {$subjectCodeTwo}\"" : (string) $subjectCodeOne;
                $csv .= "nama,email,kode_guru,subject_code,password\n";
                $csv .= "Drs. Ahmad Dahlan,ahmad@classsync.sch.id,{$sampleCodes},{$sampleMappedSubjects},guru12345\n";
                $csv .= "Siti Nurhaliza M.Pd,sitinur@classsync.sch.id,SN," . $subjectCodeTwo . ",guru12345\n";
                $csv .= "Bambang Wijaya S.Pd,bambang@classsync.sch.id,BW,,guru12345\n";
                $csv .= "Andreas Silaban S.Pd,andreas@classsync.sch.id,AS,,guru12345\n";
                break;

            case 'kelas':
                $csv .= "nama_kelas,ruangan\n";
                $csv .= "10.A,Gedung Coklat R.101\n";
                $csv .= "10.B,Gedung Coklat R.102\n";
                $csv .= "11.A,Gedung Hijau R.201\n";
                $csv .= "11.B,Gedung Hijau R.202\n";
                break;

            case 'mata-pelajaran':
                $csv .= "nama_mata_pelajaran,subject_code\n";
                $csv .= "Matematika,MTK\n";
                $csv .= "Bahasa Indonesia,BIND\n";
                $csv .= "Fisika,FIS\n";
                $csv .= "Pendidikan Agama,PAI\n";
                break;

            case 'schedule':
                $csv .= "kelas,jp_1,jp_2,jp_3,jp_4,jp_5,jp_6,jp_7,jp_8,jp_9,jp_10\n";
                $csv .= "jam_mulai,07:00,07:40,08:20,09:00,09:40,10:15,10:55,11:35,12:45,13:25\n";
                $csv .= "jam_selesai,07:40,08:20,09:00,09:40,10:15,10:55,11:35,12:15,13:25,14:05\n";
                $csv .= "10.A,AD,AD,AS,AS,BW,BW,-,-,-,-\n";
                $csv .= "10.B,SN,SN,BW,BW,AS,AS,-,-,-,-\n";
                $csv .= "11.A,BW,BW,AD,AD,SN,SN,-,-,-,-\n";
                $csv .= "11.B,AS,AS,SN,SN,AD,AD,-,-,-,-\n";
                break;
        }

        return $csv;
    }
}
