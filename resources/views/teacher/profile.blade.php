@extends('layouts.teacher')

@section('title', 'Profile | ClassSync')

@section('content')

@php
    $teacher = Auth::user()->teacher;
    $totalSessions = $teacher ? \App\Models\ClassSession::where('teacher_id', $teacher->id)->count() : 0;
    $totalSchedules = $teacher ? \App\Models\Schedule::where('teacher_id', $teacher->id)->where('is_active', true)->count() : 0;
@endphp

<div class="max-w-5xl mx-auto">

    <div class="mb-8">
        <h1 class="text-3xl font-bold text-slate-900">
            Teacher Profile
        </h1>
        <p class="text-slate-500 mt-2">
            Informasi profil dan akun pengajar ClassSync Anda.
        </p>
    </div>


    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-8">

        <div class="flex flex-col sm:flex-row items-center gap-6 mb-8 pb-8 border-b border-slate-100">

            <div class="w-24 h-24 rounded-full bg-gradient-to-tr from-blue-600 to-indigo-600 text-white flex items-center justify-center text-4xl font-bold shadow-md">
                {{ strtoupper(substr(Auth::user()->name ?? 'T', 0, 1)) }}
            </div>

            <div class="text-center sm:text-left">
                <h2 class="text-2xl font-bold text-slate-900">
                    {{ Auth::user()->name ?? 'Teacher' }}
                </h2>
                <p class="text-blue-600 font-medium text-sm mt-0.5">
                    Pengajar / Guru
                </p>
                <p class="text-slate-400 text-xs mt-1">
                    Kode Guru: <span class="font-semibold text-slate-700">{{ $teacher->teacher_code ?? 'TCH-001' }}</span>
                </p>
            </div>

        </div>


        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">

            <div>
                <label class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                    Nama Lengkap
                </label>
                <div class="mt-2 bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 font-semibold text-slate-800">
                    {{ Auth::user()->name ?? '-' }}
                </div>
            </div>


            <div>
                <label class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                    Alamat Email
                </label>
                <div class="mt-2 bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 font-semibold text-slate-800">
                    {{ Auth::user()->email ?? '-' }}
                </div>
            </div>

            <div>
                <label class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                    Kode Guru (NIP/ID)
                </label>
                <div class="mt-2 bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 font-semibold text-slate-800">
                    {{ $teacher->teacher_code ?? '-' }}
                </div>
            </div>

            <div>
                <label class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                    Peran / Role Sistem
                </label>
                <div class="mt-2 bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 font-semibold text-slate-800 capitalize">
                    {{ Auth::user()->role ?? 'Guru' }}
                </div>
            </div>

        </div>

        <!-- STATS BADGES -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 bg-slate-50 p-5 rounded-xl border border-slate-200">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center text-xl font-bold">
                    📚
                </div>
                <div>
                    <p class="text-xs text-slate-500 font-medium">Total Sesi Mengajar</p>
                    <p class="text-xl font-bold text-slate-900">{{ $totalSessions }} Sesi</p>
                </div>
            </div>

            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-purple-100 text-purple-600 flex items-center justify-center text-xl font-bold">
                    📅
                </div>
                <div>
                    <p class="text-xs text-slate-500 font-medium">Jadwal Kelas Terdaftar</p>
                    <p class="text-xl font-bold text-slate-900">{{ $totalSchedules }} Kelas</p>
                </div>
            </div>
        </div>

    </div>

</div>

@endsection