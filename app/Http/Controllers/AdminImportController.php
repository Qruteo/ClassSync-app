<?php

namespace App\Http\Controllers;

use App\Services\DataImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;

class AdminImportController extends Controller
{
    protected DataImportService $importService;

    public function __construct(DataImportService $importService)
    {
        $this->importService = $importService;
    }

    private function checkAdmin()
    {
        if (!Auth::check() || strtolower(Auth::user()->role) !== 'admin') {
            abort(403);
        }
    }

    /**
     * Halaman Utama Import Data
     */
    public function index(Request $request)
    {
        $this->checkAdmin();
        $selectedType = $request->query('type', 'siswa');

        return view('auth.admin.import.index', [
            'selectedType' => $selectedType,
        ]);
    }

    /**
     * Download Template Sample Excel/CSV
     */
    public function downloadTemplate(string $type)
    {
        $this->checkAdmin();

        $validTypes = ['siswa', 'guru', 'kelas', 'mata-pelajaran', 'schedule'];
        if (!in_array($type, $validTypes)) {
            return redirect()->back()->withErrors(['Type import tidak valid.']);
        }

        $csv = $this->importService->generateTemplate($type);
        $filename = "template_import_{$type}.csv";

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    /**
     * Upload & Parsing File Excel
     */
    public function parse(Request $request)
    {
        $this->checkAdmin();

        $request->validate([
            'file' => [
                'required',
                'file',
                'mimes:xlsx,xls,csv,txt',
                'max:5120', // 5MB
            ],
            'type' => [
                'required',
                'string',
                'in:siswa,guru,kelas,mata-pelajaran,schedule',
            ],
            'day' => [
                'nullable',
                'string',
                'in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu,Minggu',
            ],
            'mode' => [
                'nullable',
                'string',
                'in:biasa_40,insidentil_30',
            ],
            'start_time' => [
                'nullable',
                'string',
            ],
        ]);

        $file = $request->file('file');
        $type = $request->input('type');
        $options = [
            'day' => $request->input('day', 'Senin'),
            'mode' => $request->input('mode', 'biasa_40'),
            'start_time' => $request->input('start_time', '07:00'),
        ];

        // Validasi awal ukuran file
        if (!$file || !$file->isValid() || $file->getSize() === 0) {
            return redirect()->back()->withInput()->withErrors(['File Excel yang diunggah kosong (0 byte) atau tidak dapat dibaca. Silakan unduh template sample dan lengkapi data terlebih dahulu.']);
        }

        // Dapatkan path asli file dari temporary request
        $realPath = $file->getRealPath();
        if (empty($realPath) || !file_exists($realPath)) {
            $tempPath = $file->storeAs('temp_imports', 'import_' . time() . '_' . Str::random(6) . '.' . $file->getClientOriginalExtension());
            $realPath = storage_path('app/' . $tempPath);
            if (!file_exists($realPath)) {
                $realPath = storage_path('app/private/' . $tempPath);
            }
        }

        $result = $this->importService->parseAndValidate($realPath, $type, $options);

        if ($result['status'] === 'error') {
            return redirect()->back()->withInput()->withErrors([$result['message']]);
        }

        // Store batch in session
        $batchId = (string) Str::uuid();
        Session::put("import_batch_{$batchId}", $result);

        return redirect()->route('admin.import.preview', $batchId);
    }

    /**
     * Preview Hasil Validasi Import
     */
    public function preview(string $batchId)
    {
        $this->checkAdmin();

        $batch = Session::get("import_batch_{$batchId}");
        if (!$batch) {
            return redirect()->route('admin.import.index')
                ->withErrors(['Sesi preview import telah kadaluarsa. Silakan upload ulang file Excel Anda.']);
        }

        return view('auth.admin.import.preview', [
            'batchId' => $batchId,
            'batch' => $batch,
        ]);
    }

    /**
     * Eksekusi Commit Data ke Database
     */
    public function confirm(Request $request)
    {
        $this->checkAdmin();

        $request->validate([
            'batch_id' => 'required|string',
            'duplicate_strategy' => 'required|string|in:skip,update',
        ]);

        $batchId = $request->input('batch_id');
        $duplicateStrategy = $request->input('duplicate_strategy', 'skip');

        $batch = Session::get("import_batch_{$batchId}");
        if (!$batch) {
            return redirect()->route('admin.import.index')
                ->withErrors(['Sesi import telah kadaluarsa. Silakan upload ulang file Excel Anda.']);
        }

        $result = $this->importService->executeImport($batch, $duplicateStrategy);
        Session::forget("import_batch_{$batchId}");

        if ($result['status'] === 'error') {
            return redirect()->route('admin.import.index')->withErrors([$result['message']]);
        }

        $rep = $result['report'];
        $typeLabel = ucfirst($batch['type']);
        $msg = "Import {$typeLabel} Berhasil! " .
            "Berhasil Ditambahkan: {$rep['inserted']} baris | " .
            "Diperbarui: {$rep['updated']} baris | " .
            "Dilewati (Duplikat): {$rep['skipped']} baris | " .
            "Gagal: {$rep['failed']} baris.";

        // Redirect back to standard module page
        $routeTarget = match ($batch['type']) {
            'siswa' => 'admin.siswa',
            'guru' => 'admin.guru',
            'kelas' => 'admin.kelas',
            'mata-pelajaran' => 'admin.mata-pelajaran',
            'schedule' => 'admin.jadwal',
            default => 'admin.import.index',
        };

        return redirect()->route($routeTarget)->with('success', $msg);
    }
}
