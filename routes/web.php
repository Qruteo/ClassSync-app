<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminExportController;
use App\Http\Controllers\AdminImportController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\SuperAdminDashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\TeacherDashboardController;
use App\Http\Controllers\TeacherScanController;
use App\Http\Controllers\TeacherSessionController;
use App\Http\Controllers\StudentDashboardController;
use App\Http\Controllers\StudentAttendanceController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\ConfirmablePasswordController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Auth\EmailVerificationPromptController;
use App\Http\Controllers\Auth\VerifyEmailController;

/*
|--------------------------------------------------------------------------
| HOME & DASHBOARD (ROLE ROUTER)
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('dashboard');
    }

    return view('welcome');
})->name('home');

Route::get('/dashboard', function () {
    $user = auth()->user();
    return match (strtolower((string) $user->role)) {
        'admin' => redirect()->route('admin.dashboard'),
        'superadmin' => redirect()->route('superadmin.dashboard'),
        'guru' => redirect()->route('teacher.dashboard'),
        'siswa' => redirect()->route('student.dashboard'),
        default => redirect()->route('login'),
    };
})->middleware(['auth'])->name('dashboard');

Route::middleware(['auth', 'role:superadmin'])
    ->prefix('superadmin')
    ->name('superadmin.')
    ->group(function () {
        Route::get('/dashboard', [SuperAdminDashboardController::class, 'index'])->name('dashboard');
    });


/*
|--------------------------------------------------------------------------
| PROFILE & PASSWORD ROUTES
|--------------------------------------------------------------------------
*/

Route::middleware(['auth'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::put('/password', [PasswordController::class, 'update'])->name('password.update');

    // Email verification fallbacks
    Route::get('/verify-email', EmailVerificationPromptController::class)->name('verification.notice');
    Route::get('/verify-email/{id}/{hash}', VerifyEmailController::class)->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationNotificationController::class, 'store'])->middleware('throttle:6,1')->name('verification.send');
});


/*
|--------------------------------------------------------------------------
| LOGIN & REGISTER
|--------------------------------------------------------------------------
*/

Route::get('/login', [LoginController::class, 'showLogin'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->name('login.process');

Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
Route::post('/register', [RegisteredUserController::class, 'store'])->name('register.process');

Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

Route::middleware(['guest'])->group(function () {
    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])->name('password.email');
    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])->name('password.store');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/confirm-password', [ConfirmablePasswordController::class, 'show'])->name('password.confirm');
    Route::post('/confirm-password', [ConfirmablePasswordController::class, 'store']);
});


/*
|--------------------------------------------------------------------------
| ADMIN
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:admin,superadmin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        // Dashboard Admin
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard.alt');
        Route::get('/export', [AdminExportController::class, 'index'])->name('export');
        Route::post('/export', [AdminExportController::class, 'export'])->name('export.download');
        Route::get('/export/download', [AdminExportController::class, 'export'])->name('export.download.get');

        /*
        | SISWA
        */
        Route::get('/siswa', [AdminDashboardController::class, 'siswa'])->name('siswa');
        Route::get('/siswa/create', [AdminDashboardController::class, 'siswaCreate'])->name('siswa.create');
        Route::post('/siswa', [AdminDashboardController::class, 'siswaStore'])->name('siswa.store');
        Route::post('/siswa/bulk-delete', [AdminDashboardController::class, 'siswaBulkDestroy'])->name('siswa.bulk-destroy');
        Route::get('/siswa/{student}/edit', [AdminDashboardController::class, 'siswaEdit'])->name('siswa.edit');
        Route::put('/siswa/{student}', [AdminDashboardController::class, 'siswaUpdate'])->name('siswa.update');
        Route::delete('/siswa/{student}', [AdminDashboardController::class, 'siswaDestroy'])->name('siswa.destroy');

        /*
        | GURU
        */
        Route::get('/guru', [AdminDashboardController::class, 'guru'])->name('guru');
        Route::get('/guru/create', [AdminDashboardController::class, 'guruCreate'])->name('guru.create');
        Route::post('/guru', [AdminDashboardController::class, 'guruStore'])->name('guru.store');
        Route::post('/guru/bulk-delete', [AdminDashboardController::class, 'guruBulkDestroy'])->name('guru.bulk-destroy');
        Route::get('/guru/{teacher}/edit', [AdminDashboardController::class, 'guruEdit'])->name('guru.edit');
        Route::put('/guru/{teacher}', [AdminDashboardController::class, 'guruUpdate'])->name('guru.update');
        Route::delete('/guru/{teacher}', [AdminDashboardController::class, 'guruDestroy'])->name('guru.destroy');

        /*
        | KELAS
        */
        Route::get('/kelas', [AdminDashboardController::class, 'kelas'])->name('kelas');
        Route::get('/kelas/create', [AdminDashboardController::class, 'kelasCreate'])->name('kelas.create');
        Route::post('/kelas', [AdminDashboardController::class, 'kelasStore'])->name('kelas.store');
        Route::post('/kelas/bulk-delete', [AdminDashboardController::class, 'kelasBulkDestroy'])->name('kelas.bulk-destroy');
        Route::get('/kelas/{classRoom}/edit', [AdminDashboardController::class, 'kelasEdit'])->name('kelas.edit');
        Route::put('/kelas/{classRoom}', [AdminDashboardController::class, 'kelasUpdate'])->name('kelas.update');
        Route::delete('/kelas/{classRoom}', [AdminDashboardController::class, 'kelasDestroy'])->name('kelas.destroy');

        /*
        | SISWA DALAM KELAS
        */
        Route::get('/kelas/{classRoom}/students', [AdminDashboardController::class, 'kelasStudents'])->name('kelas.students');
        Route::post('/kelas/{classRoom}/students', [AdminDashboardController::class, 'kelasStudentStore'])->name('kelas.students.store');
        Route::delete('/kelas/{classRoom}/students/{student}', [AdminDashboardController::class, 'kelasStudentDestroy'])->name('kelas.students.destroy');

        /*
        | MATA PELAJARAN
        */
        Route::get('/mata-pelajaran', [AdminDashboardController::class, 'mataPelajaran'])->name('mata-pelajaran');
        Route::get('/mata-pelajaran/create', [AdminDashboardController::class, 'mataPelajaranCreate'])->name('mata-pelajaran.create');
        Route::post('/mata-pelajaran', [AdminDashboardController::class, 'mataPelajaranStore'])->name('mata-pelajaran.store');
        Route::post('/mata-pelajaran/bulk-delete', [AdminDashboardController::class, 'mataPelajaranBulkDestroy'])->name('mata-pelajaran.bulk-destroy');
        Route::get('/mata-pelajaran/{subject}/edit', [AdminDashboardController::class, 'mataPelajaranEdit'])->name('mata-pelajaran.edit');
        Route::put('/mata-pelajaran/{subject}', [AdminDashboardController::class, 'mataPelajaranUpdate'])->name('mata-pelajaran.update');
        Route::delete('/mata-pelajaran/{subject}', [AdminDashboardController::class, 'mataPelajaranDestroy'])->name('mata-pelajaran.destroy');

        /*
        | JADWAL
        */
        Route::get('/jadwal', [AdminDashboardController::class, 'jadwal'])->name('jadwal');
        Route::get('/jadwal/create', [AdminDashboardController::class, 'jadwalCreate'])->name('jadwal.create');
        Route::post('/jadwal', [AdminDashboardController::class, 'jadwalStore'])->name('jadwal.store');
        Route::post('/jadwal/bulk-delete', [AdminDashboardController::class, 'jadwalBulkDestroy'])->name('jadwal.bulk-destroy');
        Route::get('/jadwal/{schedule}/edit', [AdminDashboardController::class, 'jadwalEdit'])->name('jadwal.edit');
        Route::put('/jadwal/{schedule}', [AdminDashboardController::class, 'jadwalUpdate'])->name('jadwal.update');
        Route::delete('/jadwal/{schedule}', [AdminDashboardController::class, 'jadwalDestroy'])->name('jadwal.destroy');

        /*
        | ABSENSI
        */
        Route::get('/absensi', [AdminDashboardController::class, 'absensi'])->name('absensi');
        Route::get('/absensi/data', [AdminDashboardController::class, 'absensiData'])->name('absensi.data');
        Route::get('/absensi/export', [AdminDashboardController::class, 'absensiExport'])->name('absensi.export');

        /*
        | MONITORING KEHADIRAN GURU (REAL-TIME & HISTORICAL)
        */
        Route::get('/monitoring', [AdminDashboardController::class, 'monitoring'])->name('monitoring');
        Route::get('/monitoring/data', [AdminDashboardController::class, 'monitoringData'])->name('monitoring.data');

        /*
        | IMPORT DATA (EXCEL / CSV)
        */
        Route::get('/import', [AdminImportController::class, 'index'])->name('import.index');
        Route::get('/import/template/{type}', [AdminImportController::class, 'downloadTemplate'])->name('import.template');
        Route::post('/import/parse', [AdminImportController::class, 'parse'])->name('import.parse');
        Route::get('/import/preview/{batchId}', [AdminImportController::class, 'preview'])->name('import.preview');
        Route::post('/import/confirm', [AdminImportController::class, 'confirm'])->name('import.confirm');

    });


/*
|--------------------------------------------------------------------------
| TEACHER / GURU
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:guru'])
    ->prefix('teacher')
    ->name('teacher.')
    ->group(function () {

        Route::get('/dashboard', [TeacherDashboardController::class, 'index'])->name('dashboard');
        Route::get('/attendance', [TeacherDashboardController::class, 'attendance'])->name('attendance');
        Route::get('/schedule', [TeacherDashboardController::class, 'schedule'])->name('schedule');
        Route::get('/profile', function () {
            return view('teacher.profile');
        })->name('profile');

        /*
        | SCAN QR
        */
        Route::get('/scan', [TeacherScanController::class, 'scan'])->name('scan');
        Route::post('/scan/validate', [TeacherScanController::class, 'validateQr'])->name('scan.validate');

        /*
        | CURRENT SESSION
        */
        Route::get('/session/{classSession}', [TeacherSessionController::class, 'show'])->name('session');
        Route::post('/session/{classSession}/attendance', [TeacherSessionController::class, 'attendance'])->name('session.attendance');
        Route::post('/session/{classSession}/finish', [TeacherSessionController::class, 'finish'])->name('session.finish');
        Route::get('/session/{classSession}/export', [TeacherSessionController::class, 'export'])->name('session.export');

        /*
        | MY SESSIONS
        */
        Route::get('/sessions', [TeacherDashboardController::class, 'sessions'])->name('sessions');
        Route::get('/current-session', [TeacherDashboardController::class, 'current'])->name('current-session');

    });


/*
|--------------------------------------------------------------------------
| STUDENT / SISWA
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:siswa'])
    ->prefix('student')
    ->name('student.')
    ->group(function () {

        Route::get('/dashboard', [StudentDashboardController::class, 'index'])->name('dashboard');
        Route::post('/session/{classSession}/attendance', [StudentAttendanceController::class, 'store'])
            ->middleware(['signed', 'throttle:10,1'])
            ->name('attendance.store');

    });