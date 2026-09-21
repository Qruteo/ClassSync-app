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
                if (!in_array('subject_id', $headers)) $errors[] = "Kolom 'Subject ID' wajib ada dan harus mengacu ke ID pada tabel mata pelajaran.";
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
        $teachersMap = Teacher::with(['user', 'subject'])->get()->keyBy(fn($t) => strtoupper(trim($t->teacher_code)));
        $classesMap = ClassRoom::all()->keyBy(fn($c) => strtoupper(trim($c->name)));
        $existingUsersEmail = User::pluck('id', 'email')->mapWithKeys(fn($id, $e) => [strtolower(trim($e)) => $id])->all();
        $existingUsersNis = User::whereNotNull('nis')->pluck('id', 'nis')->mapWithKeys(fn($id, $n) => [strtoupper(trim($n)) => $id])->all();
        $existingSubjects = Subject::pluck('id', 'name')->mapWithKeys(fn($id, $n) => [strtoupper(trim($n)) => $id])->all();
        $subjectIds = Subject::pluck('name', 'id')->all();

        // Time slots generation for schedule
        $day = $options['day'] ?? 'Senin';
        $timeMode = $options['mode'] ?? 'biasa_40';
        $startTime = $options['start_time'] ?? '07:00';
        $timeSlots = $this->generateTimeSlots($startTime, $timeMode);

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
                $password = trim($row['password'] ?? '12345678');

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
                $kodeGuru = strtoupper(trim($row['kode_guru'] ?? ''));
                $subjectId = trim($row['subject_id'] ?? '');
                $password = trim($row['password'] ?? '12345678');

                if (empty($nama)) $errors[] = "Nama tidak boleh kosong.";
                if (empty($email)) {
                    $errors[] = "Email tidak boleh kosong.";
                } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $errors[] = "Format email tidak valid ($email).";
                }
                if (empty($kodeGuru)) {
                    $errors[] = "Kode guru tidak boleh kosong.";
                }

                if ($subjectId !== '') {
                    if (!ctype_digit($subjectId) || !isset($subjectIds[(int) $subjectId])) {
                        $errors[] = "Subject ID '$subjectId' tidak ditemukan pada tabel mata pelajaran.";
                    }
                }

                if (!empty($kodeGuru) && isset($seenKeys['kode'][$kodeGuru])) {
                    $isDuplicate = true;
                    $dupReason = "Kode guru '$kodeGuru' duplikat di dalam file.";
                } else {
                    $seenKeys['kode'][$kodeGuru] = true;
                }

                if (!$isDuplicate && !empty($email) && isset($existingUsersEmail[$email])) {
                    $isDuplicate = true;
                    $dupReason = "Email '$email' sudah terdaftar di database.";
                }
                if (!$isDuplicate && !empty($kodeGuru) && isset($teachersMap[$kodeGuru])) {
                    $isDuplicate = true;
                    $dupReason = "Kode guru '$kodeGuru' sudah terdaftar di database.";
                }

                $rowData = [
                    'row_num' => $rowNum,
                    'nama' => $nama,
                    'email' => $email,
                    'kode_guru' => $kodeGuru,
                    'subject_id' => $subjectId !== '' ? (int) $subjectId : null,
                    'subject_name' => $subjectId !== '' ? ($subjectIds[(int) $subjectId] ?? '-') : 'Umum',
                    'password' => $password,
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

                if (empty($namaMapel)) $errors[] = "Nama mata pelajaran tidak boleh kosong.";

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

                $rowData = [
                    'row_num' => $rowNum,
                    'nama_mata_pelajaran' => $namaMapel,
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
                        } else {
                            $teacher = $teachersMap[$code];
                            $timeInfo = $timeSlots[$jp - 1] ?? null;
                            $slots[] = [
                                'jp' => $jp,
                                'kode_guru' => $code,
                                'teacher_id' => $teacher->id,
                                'teacher_name' => $teacher->user->name ?? $code,
                                'start_time' => $timeInfo['start'],
                                'end_time' => $timeInfo['end'],
                            ];
                        }
                    }
                }

                if (empty($slots) && empty($errors)) {
                    $errors[] = "Semua JP (1-10) kosong pada baris ini.";
                }

                // Check DB duplicate schedule for class & day
                if ($classObj) {
                    $hasDbSched = Schedule::where('class_id', $classObj->id)->where('day', $day)->exists();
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
                    'mode' => $timeMode,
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
            $defaultSubject = Subject::firstOrCreate(['name' => 'Umum']);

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
                    $email = $data['email'];
                    $kodeGuru = $data['kode_guru'];
                    $user = User::where('email', $email)->first();

                    if (!$user) {
                        $teacher = Teacher::where('teacher_code', $kodeGuru)->first();
                        if ($teacher) $user = $teacher->user;
                    }

                    if ($user) {
                        if ($duplicateStrategy === 'update') {
                            $user->name = $data['nama'];
                            $user->email = $email;
                            if (!empty($data['password'])) $user->password = bcrypt($data['password']);
                            $user->save();

                            $teacher = $user->teacher;
                            if ($teacher) {
                                $teacher->update([
                                    'teacher_code' => $kodeGuru,
                                    'subject_id' => $data['subject_id'],
                                ]);

                                if (!empty($data['subject_id'])) {
                                    $teacher->schedules()->update([
                                        'subject_id' => $data['subject_id'],
                                    ]);
                                }
                            } else {
                                Teacher::create([
                                    'user_id' => $user->id,
                                    'teacher_code' => $kodeGuru,
                                    'subject_id' => $data['subject_id'],
                                ]);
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

                        Teacher::create([
                            'user_id' => $user->id,
                            'teacher_code' => $kodeGuru,
                            'subject_id' => $data['subject_id'],
                        ]);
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
                    $subject = Subject::where('name', $namaMapel)->first();

                    if ($subject) {
                        $report['skipped']++;
                    } else {
                        Subject::create(['name' => $namaMapel]);
                        $report['inserted']++;
                    }

                } elseif ($type === 'schedule') {
                    $kelasStr = $data['kelas'];
                    $day = $data['day'];
                    $classObj = ClassRoom::firstOrCreate(
                        ['name' => $kelasStr],
                        ['qr_token' => (string) Str::uuid()]
                    );

                    $hasExisting = Schedule::where('class_id', $classObj->id)->where('day', $day)->exists();

                    if ($duplicateStrategy === 'update') {
                        Schedule::where('class_id', $classObj->id)->where('day', $day)->delete();
                    }

                    $addedCount = 0;
                    foreach ($data['slots'] as $slot) {
                        Schedule::create([
                            'class_id' => $classObj->id,
                            'teacher_id' => $slot['teacher_id'],
                            'subject_id' => $slot['subject_id'] ?? $teachersMap[$slot['kode_guru']]->subject_id ?? $defaultSubject->id,
                            'day' => $day,
                            'start_time' => $slot['start_time'],
                            'end_time' => $slot['end_time'],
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
                $sampleSubjectIds = Subject::orderBy('id')->limit(2)->pluck('id')->values();
                $subjectIdOne = $sampleSubjectIds->get(0, '');
                $subjectIdTwo = $sampleSubjectIds->get(1, '');
                $csv .= "nama,email,kode_guru,subject_id,password\n";
                $csv .= "Drs. Ahmad Dahlan,ahmad@classsync.sch.id,AD,{$subjectIdOne},guru12345\n";
                $csv .= "Siti Nurhaliza M.Pd,sitinur@classsync.sch.id,SN,{$subjectIdTwo},guru12345\n";
                $csv .= "Bambang Wijaya S.Pd,bambang@classsync.sch.id,BW,,guru12345\n";
                break;

            case 'kelas':
                $csv .= "nama_kelas,ruangan\n";
                $csv .= "10.A,Gedung A R.101\n";
                $csv .= "10.B,Gedung A R.102\n";
                $csv .= "11.IPA1,Gedung B R.201\n";
                break;

            case 'mata-pelajaran':
                $csv .= "nama_mata_pelajaran\n";
                $csv .= "Matematika\n";
                $csv .= "Bahasa Indonesia\n";
                $csv .= "Fisika\n";
                $csv .= "Pendidikan Agama\n";
                break;

            case 'schedule':
                $csv .= "kelas,jp_1,jp_2,jp_3,jp_4,jp_5,jp_6,jp_7,jp_8,jp_9,jp_10\n";
                $csv .= "10.A,AD,AD,SN,SN,BW,BW,-,-,-,-\n";
                $csv .= "10.B,SN,SN,BW,BW,AD,AD,-,-,-,-\n";
                $csv .= "11.IPA1,BW,BW,AD,AD,SN,SN,-,-,-,-\n";
                break;
        }

        return $csv;
    }
}
