@extends('layouts.teacher')

@section('title', 'Schedule | ClassSync')

@section('content')

<div class="max-w-7xl mx-auto">

    <div class="mb-8">
        <h1 class="text-3xl font-bold text-slate-900">
            Teaching Schedule
        </h1>
        <p class="text-slate-500 mt-2">
            Jadwal mengajar lengkap Anda yang terdaftar di sistem ClassSync.
        </p>
    </div>


    <div class="grid gap-4">

        @forelse($schedules as $sched)
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">

                    <div class="flex flex-col md:flex-row md:items-center gap-6">
                        <div class="text-center min-w-[110px]">
                            <p class="text-2xl font-bold text-blue-600">
                                {{ \Carbon\Carbon::parse($sched->start_time)->format('H:i') }}
                            </p>
                            <p class="text-sm text-slate-400">
                                s/d {{ \Carbon\Carbon::parse($sched->end_time)->format('H:i') }}
                            </p>
                        </div>

                        <div class="hidden md:block w-px h-14 bg-slate-200"></div>

                        <div>
                            <div class="flex items-center gap-2 mb-1">
                                <span class="px-2.5 py-0.5 rounded-md bg-blue-50 text-blue-700 text-xs font-semibold uppercase tracking-wider">
                                    {{ $sched->day }}
                                </span>
                                <h3 class="font-bold text-lg text-slate-900">
                                    {{ $sched->classRoom?->name ?? 'Kelas' }}
                                </h3>
                            </div>

                            <p class="text-slate-600 font-medium">
                                {{ $sched->subject?->name ?? 'Mata Pelajaran' }}
                            </p>

                            <p class="text-sm text-slate-400 mt-1">
                                📍 Ruang: {{ $sched->classRoom?->name ?? '-' }}
                            </p>
                        </div>
                    </div>

                    <div>
                        <a href="{{ route('teacher.scan') }}" class="inline-flex items-center gap-2 bg-slate-100 hover:bg-blue-600 hover:text-white text-slate-700 text-sm font-semibold px-4 py-2.5 rounded-lg transition">
                            📷 Scan QR Kelas
                        </a>
                    </div>

                </div>
            </div>
        @empty
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-12 text-center text-slate-500">
                <div class="text-4xl mb-3">📅</div>
                <h3 class="text-lg font-semibold text-slate-800">Belum ada jadwal mengajar</h3>
                <p class="text-sm text-slate-500 mt-1">Anda belum memiliki jadwal mengajar yang terdaftar.</p>
            </div>
        @endforelse

    </div>

</div>

@endsection