@extends('layouts.teacher')

@section('title', 'Statistik Kehadiran | ClassSync')
@section('page-title', 'Statistik Kehadiran')

@section('content')
<div class="max-w-7xl mx-auto space-y-8">
    <div>
        <h1 class="text-3xl font-bold text-slate-900">Statistik Kehadiran</h1>
        <p class="text-slate-500 mt-2">Ringkasan persentase kehadiran mengajar, ketepatan waktu, dan presensi siswa.</p>
    </div>

    <form method="GET" action="{{ route('teacher.attendance') }}" class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-3">
            <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Cari kelas, mapel, tanggal..." class="lg:col-span-2 rounded-lg border-slate-300 text-sm">
            <select name="class_id" class="rounded-lg border-slate-300 text-sm">
                <option value="">Semua Kelas</option>
                @foreach($classes as $class)
                    <option value="{{ $class->id }}" @selected(($filters['class_id'] ?? '') == $class->id)>{{ $class->name }}</option>
                @endforeach
            </select>
            <select name="subject_id" class="rounded-lg border-slate-300 text-sm">
                <option value="">Semua Mata Pelajaran</option>
                @foreach($subjects as $subject)
                    <option value="{{ $subject->id }}" @selected(($filters['subject_id'] ?? '') == $subject->id)>{{ $subject->name }}</option>
                @endforeach
            </select>
            <select name="status" class="rounded-lg border-slate-300 text-sm">
                <option value="">Semua Status Sesi</option>
                <option value="ongoing" @selected(($filters['status'] ?? '') === 'ongoing')>Ongoing</option>
                <option value="completed" @selected(($filters['status'] ?? '') === 'completed')>Completed</option>
            </select>
        </div>
        <div class="flex flex-col sm:flex-row gap-3 mt-3">
            <label class="flex-1 text-xs font-semibold text-slate-500">Dari tanggal
                <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
            </label>
            <label class="flex-1 text-xs font-semibold text-slate-500">Sampai tanggal
                <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
            </label>
            <div class="flex items-end gap-2">
                <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white">Terapkan</button>
                <a href="{{ route('teacher.attendance') }}" class="rounded-lg bg-white px-4 py-2 text-sm font-semibold text-slate-600 border border-slate-300">Reset</a>
            </div>
        </div>
    </form>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="bg-white rounded-2xl border border-emerald-200 p-6 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Persentase Kehadiran Mengajar</p>
            <p class="text-4xl font-extrabold text-emerald-600 mt-3">{{ number_format($attendancePercentage, 1) }}%</p>
            <p class="text-sm text-slate-500 mt-2">{{ $totalMasukMengajar }} hadir dari {{ $totalScheduled }} jadwal</p>
        </div>
        <div class="bg-white rounded-2xl border border-blue-200 p-6 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Ketepatan Waktu</p>
            <p class="text-4xl font-extrabold text-blue-600 mt-3">{{ number_format($punctualityPercentage, 1) }}%</p>
            <p class="text-sm text-slate-500 mt-2">{{ $totalTerlambatToleransi }} sesi terlambat melewati toleransi</p>
        </div>
        <div class="bg-white rounded-2xl border border-indigo-200 p-6 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Persentase Kehadiran Siswa</p>
            <p class="text-4xl font-extrabold text-indigo-600 mt-3">{{ number_format($studentAttendancePercentage, 1) }}%</p>
            <p class="text-sm text-slate-500 mt-2">{{ $studentAttendanceTotals['present'] }} dari {{ $studentAttendanceTotals['total'] }} slot siswa</p>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Total Jadwal</p>
            <p class="text-3xl font-extrabold text-slate-900 mt-2">{{ $totalScheduled }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-rose-200 p-6 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wider text-rose-500">Tidak Masuk Sama Sekali</p>
            <p class="text-3xl font-extrabold text-rose-600 mt-2">{{ $totalTidakMasuk }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-amber-200 p-6 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wider text-amber-500">Sesi Terlambat</p>
            <p class="text-3xl font-extrabold text-amber-600 mt-2">{{ $totalTerlambatToleransi }}</p>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
        <h2 class="text-xl font-bold text-slate-900">Interpretasi Statistik</h2>
        <ul class="mt-4 space-y-2 text-sm text-slate-600">
            <li>• Kehadiran mengajar dihitung dari sesi yang dibuka dibandingkan seluruh jadwal yang sudah berakhir pada periode filter.</li>
            <li>• Ketepatan waktu menghitung sesi yang dibuka maksimal 15 menit setelah jadwal mulai.</li>
            <li>• Kehadiran siswa menghitung status Hadir dan Terlambat dari seluruh siswa terdaftar pada sesi yang sesuai filter.</li>
        </ul>
    </div>
</div>
@endsection
