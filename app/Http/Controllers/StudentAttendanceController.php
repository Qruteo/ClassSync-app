<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\ClassSession;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StudentAttendanceController extends Controller
{
    public function store(Request $request, ClassSession $classSession)
    {
        $user = Auth::user();

        if ($user->role !== 'siswa') {
            abort(403);
        }

        // Pastikan session masih aktif
        if (! $classSession->isActive()) {
            return back()->with('error', 'Session sudah berakhir.');
        }

        // Pastikan siswa memang terdaftar di kelas tersebut
        $isStudent = $classSession->schedule
            ->classRoom
            ->students()
            ->where('users.id', $user->id)
            ->exists();

        if (!$isStudent) {
            abort(403, 'Anda bukan siswa di kelas ini.');
        }

        // Jangan ubah status atau waktu yang sudah tercatat pada submission pertama.
        try {
            Attendance::firstOrCreate(
                [
                    'class_session_id' => $classSession->id,
                    'student_id' => $user->id,
                ],
                [
                    'status' => 'present',
                    'attendance_time' => now(),
                ]
            );
        } catch (UniqueConstraintViolationException $exception) {
            // A simultaneous check-in may have created this row after firstOrCreate queried.
            // Leave that winning row untouched, including its status and recorded time.
            $attendance = Attendance::where('class_session_id', $classSession->id)
                ->where('student_id', $user->id)
                ->first();

            if (! $attendance) {
                throw $exception;
            }
        }

        return back()->with('success', 'Absensi berhasil dicatat.');
    }
}