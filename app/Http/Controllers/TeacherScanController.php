<?php

namespace App\Http\Controllers;

use App\Models\ClassRoom;
use App\Models\Schedule;
use App\Models\ClassSession;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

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
        ->where(function ($query) use ($todayIndo) {
            $query->where('day', $todayIndo)
                  ->orWhere('day', now()->format('l'));
        })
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

        foreach ($schedules as $item) {
            $itemStartTime = Carbon::parse($today . ' ' . $item->start_time)->subMinutes($toleranceMinutes);
            $itemEndTime = Carbon::parse($today . ' ' . $item->end_time);

            if ($now->gte($itemStartTime) && $now->lt($itemEndTime)) {
                $schedule = $item;
                $endTime = $itemEndTime;
                break;
            }
        }

        if (!$schedule) {
            $firstUpcoming = $schedules
                ->map(fn($item) => Carbon::parse($today . ' ' . $item->start_time))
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
        // 6. CARI SESSION HARI INI
        // =================================================

        $classSession = ClassSession::where(
            'schedule_id',
            $schedule->id
        )
        ->where(
            'teacher_id',
            $teacher->id
        )
        ->whereDate(
            'session_date',
            $today
        )
        ->latest('created_at')
        ->first();


        // =================================================
        // 7. JIKA SESSION MASIH AKTIF
        // =================================================

        if ($classSession && $classSession->isActive()) {

            return redirect()
                ->route('teacher.session', [
                    'classSession' => $classSession->id,
                ]);
        }


        // =================================================
        // 8. JIKA SESSION LAMA SUDAH SELESAI
        //    BUAT SESSION BARU
        // =================================================

        $classSession = ClassSession::create([
            'schedule_id' => $schedule->id,
            'teacher_id' => $teacher->id,
            'session_date' => $today,
            'start_time' => $now,
            'end_time' => null,
            'expires_at' => $endTime,
            'status' => 'ongoing',
        ]);


        // =================================================
        // 9. BUKA TEACHING SESSION
        // =================================================

        return redirect()
            ->route('teacher.session', [
                'classSession' => $classSession->id,
            ]);
    }
}