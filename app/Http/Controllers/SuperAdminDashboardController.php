<?php

namespace App\Http\Controllers;

use App\Models\ClassRoom;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SuperAdminDashboardController extends Controller
{
    public function index(): View
    {
        $schools = collect(['users', 'classes', 'schedules', 'attendances'])
            ->flatMap(fn (string $table): Collection => DB::table($table)
                ->whereNotNull('school_id')
                ->distinct()
                ->pluck('school_id'))
            ->unique()
            ->sort()
            ->values()
            ->map(fn (int $schoolId): object => (object) ['id' => $schoolId]);

        $totalAdmins = User::query()->whereRaw('LOWER(role) = ?', ['admin'])->count();
        $totalGuru = User::query()->whereRaw('LOWER(role) = ?', ['guru'])->count();
        $totalSiswa = User::query()->whereRaw('LOWER(role) = ?', ['siswa'])->count();
        $totalKelas = ClassRoom::query()->count();
        $totalMataPelajaran = Subject::query()->count();

        return view('auth.superadmin.dashboard', [
            'totalSchools' => $schools->count(),
            'schools' => $schools,
            'totalAdmins' => $totalAdmins,
            'totalTeachers' => $totalGuru,
            'totalStudents' => $totalSiswa,
            'totalClasses' => $totalKelas,
            'totalSubjects' => $totalMataPelajaran,
            'totalGuru' => $totalGuru,
            'totalSiswa' => $totalSiswa,
            'totalKelas' => $totalKelas,
            'totalMataPelajaran' => $totalMataPelajaran,
        ]);
    }
}
