<?php

namespace App\Http\Controllers;

use App\Models\ClassRoom;
use App\Models\Schedule;
use App\Models\ClassSession;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TeacherScanController extends Controller
{
    /**
     * Menampilkan halaman scanner QR.
     */
    public function scan()
    {
        return view('teacher.scan');
    }


    /**
     * Memvalidasi QR kelas dan membuka/membuat teaching session.
     */
    public function validateQr(Request $request)
    {
        $request->validate([
            'qr_token' => 'required|string',
        ]);

        $user = Auth::user();

        // Pastikan user adalah guru
        if (!$user || $user->role !== 'guru') {
            abort(403, 'Akses ditolak.');
        }

        $teacher = $user->teacher;

        if (!$teacher) {
            abort(403, 'Akun ini belum terhubung dengan data guru.');
        }


        // =================================================
        // 1. CARI KELAS BERDASARKAN QR
        // =================================================

        $classRoom = ClassRoom::where(
            'qr_token',
            $request->qr_token
        )->first();

        if (!$classRoom) {
            return back()
                ->with('error', 'QR Code kelas tidak valid.');
        }


        // =================================================
        // 2. CARI JADWAL GURU UNTUK KELAS TERSEBUT HARI INI
        // =================================================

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

        $schedules = Schedule::with([
            'classRoom',
            'subject',
        ])
        ->where('teacher_id', $teacher->id)
        ->where('class_id', $classRoom->id)
        ->where('is_active', true)
        ->where(function ($query) use ($todayIndo) {
            $query->where('day', $todayIndo)
                  ->orWhere('day', now()->format('l'));
        })
        ->orderBy('start_time')
        ->get();

        if ($schedules->isEmpty()) {
            return back()
                ->with(
                    'error',
                    'Tidak ada jadwal Anda untuk kelas ini hari ini.'
                );
        }


        // =================================================
        // 3. CARI JADWAL YANG COCOK WAKTU SAAT INI (TOLERANSI 15 MENIT)
        // =================================================

        $now = now();
        $today = $now->toDateString();
        $toleranceMinutes = 15; // Boleh scan 15 menit sebelum kelas mulai

        $schedule = null;
        $endTime = null;
        $scheduleBlocks = [];

        foreach ($schedules as $item) {
            $itemStartTime = Carbon::parse($today . ' ' . $item->start_time);
            $itemEndTime = Carbon::parse($today . ' ' . $item->end_time);
            $lastBlockIndex = array_key_last($scheduleBlocks);

            if (
                $lastBlockIndex !== null
                && (int) $scheduleBlocks[$lastBlockIndex]['schedule']->subject_id === (int) $item->subject_id
                && $itemStartTime->lte($scheduleBlocks[$lastBlockIndex]['end_time'])
            ) {
                if ($itemEndTime->gt($scheduleBlocks[$lastBlockIndex]['end_time'])) {
                    $scheduleBlocks[$lastBlockIndex]['end_time'] = $itemEndTime;
                }
                continue;
            }

            $scheduleBlocks[] = [
                'schedule' => $item,
                'start_time' => $itemStartTime,
                'end_time' => $itemEndTime,
            ];
        }

        foreach ($scheduleBlocks as $block) {
            $blockStartTime = $block['start_time']->copy()->subMinutes($toleranceMinutes);

            if ($now->gte($blockStartTime) && $now->lt($block['end_time'])) {
                $schedule = $block['schedule'];
                $endTime = $block['end_time'];
                break;
            }
        }

        if (!$schedule) {
            $firstUpcoming = collect($scheduleBlocks)
                ->map(fn($block) => $block['start_time'])
                ->filter(fn($time) => $now->lt($time))
                ->sort()
                ->first();

            if ($firstUpcoming) {
                return back()->with(
                    'error',
                    'Session belum bisa dimulai. Jadwal terdekat jam ' . $firstUpcoming->format('H:i') . '.'
                );
            }

            return back()->with(
                'error',
                'Jadwal Anda untuk kelas ini hari ini sudah selesai.'
            );
        }


        // =================================================
        // 4. CARI SESSION HARI INI & VALIDASI DOUBLE SCAN
        // =================================================

        $existingSession = ClassSession::where('schedule_id', $schedule->id)
            ->where('teacher_id', $teacher->id)
            ->whereDate('session_date', $today)
            ->latest('created_at')
            ->first();

        // JIKA SESSION SUDAH ADA
        if ($existingSession) {
            // Jika sesi sudah selesai / disubmit, tolak scan berulang
            if (in_array($existingSession->status, ['completed', 'finished'])) {
                return redirect()
                    ->route('teacher.dashboard')
                    ->with('error', 'Sesi pembelajaran untuk jadwal ini sudah selesai dan telah disubmit hari ini. Presensi mengajar tidak dapat dicatat berulang.');
            }

            // Jika sesi masih berstatus ongoing
            if ($existingSession->status === 'ongoing') {
                // Periksa apakah waktu expired sesi sudah terlewati
                if ($existingSession->expires_at && now()->gte($existingSession->expires_at)) {
                    return redirect()
                        ->route('teacher.dashboard')
                        ->with('error', 'Waktu sesi pembelajaran untuk jadwal ini sudah berakhir.');
                }

                // Sesi masih aktif, arahkan ke halaman sesi tanpa membuat sesi baru
                return redirect()
                    ->route('teacher.session', [
                        'classSession' => $existingSession->id,
                    ])
                    ->with('info', 'Sesi pembelajaran untuk kelas ini sedang berlangsung.');
            }
        }


        // =================================================
        // 5. BUAT SESSION BARU (DENGAN LOCK DATABASE)
        // =================================================

        $classSession = DB::transaction(function () use ($schedule, $teacher, $today, $now, $endTime) {
            // Double check di dalam transaksi untuk mencegah race condition
            $locked = ClassSession::where('schedule_id', $schedule->id)
                ->where('teacher_id', $teacher->id)
                ->whereDate('session_date', $today)
                ->lockForUpdate()
                ->first();

            if ($locked) {
                return $locked;
            }

            return ClassSession::create([
                'schedule_id' => $schedule->id,
                'teacher_id' => $teacher->id,
                'session_date' => $today,
                'start_time' => $now,
                'end_time' => null,
                'expires_at' => $endTime,
                'status' => 'ongoing',
            ]);
        });


        // Jika sesi yang diperoleh ternyata sudah completed (dari race request)
        if (in_array($classSession->status, ['completed', 'finished'])) {
            return redirect()
                ->route('teacher.dashboard')
                ->with('error', 'Sesi pembelajaran untuk jadwal ini sudah selesai dan telah disubmit hari ini.');
        }


        // =================================================
        // 6. BUKA TEACHING SESSION
        // =================================================

        return redirect()
            ->route('teacher.session', [
                'classSession' => $classSession->id,
            ]);
    }
}