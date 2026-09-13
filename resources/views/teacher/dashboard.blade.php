@extends('layouts.teacher')

@section('title', 'Dashboard | ClassSync')

@section('content')

<div class="max-w-7xl mx-auto">

    <!-- ================= HEADER ================= -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-8">
        <div>
            <h1 class="text-3xl font-bold text-slate-900">
                Good morning, {{ Auth::user()->name ?? 'Teacher' }} 👋
            </h1>
            <p class="mt-2 text-slate-500">
                Welcome back to your teaching dashboard.
            </p>
        </div>

        <!-- PROFILE -->
        <div class="flex items-center gap-3">
            <div class="text-right">
                <p class="font-semibold text-slate-800">
                    {{ Auth::user()->name ?? 'Teacher' }}
                </p>
                <p class="text-sm text-slate-500">
                    Teacher
                </p>
            </div>
            <div class="w-12 h-12 rounded-full bg-blue-600 text-white flex items-center justify-center text-lg font-bold">
                {{ strtoupper(substr(Auth::user()->name ?? 'T', 0, 1)) }}
            </div>
        </div>
    </div>


    <!-- ================= SCAN CLASS QR ACTION ================= -->
    <div class="mb-8 bg-gradient-to-r from-blue-600 to-indigo-600 rounded-2xl p-6 text-white shadow-sm flex flex-col sm:flex-row items-center justify-between gap-5">
        <div class="flex items-center gap-4">
            <div class="w-14 h-14 rounded-2xl bg-white/20 backdrop-blur-md flex items-center justify-center text-3xl shrink-0">
                📷
            </div>
            <div>
                <h2 class="text-xl font-bold text-white">
                    Scan Class QR
                </h2>
                <p class="text-blue-100 text-sm mt-0.5">
                    Arahkan kamera ke QR Code kelas untuk memulai atau membuka sesi mengajar hari ini.
                </p>
            </div>
        </div>

        <div class="flex items-center gap-3 w-full sm:w-auto shrink-0">
            @if(isset($currentSession) && $currentSession)
                <a href="{{ route('teacher.session', $currentSession->id) }}" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 bg-emerald-500 hover:bg-emerald-600 text-white font-semibold px-5 py-3 rounded-xl shadow transition duration-200 text-sm whitespace-nowrap">
                    <span class="w-2.5 h-2.5 rounded-full bg-white animate-pulse"></span> Sesi Sedang Berlangsung
                </a>
            @endif
            <a href="{{ route('teacher.scan') }}" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 bg-white text-blue-600 hover:bg-blue-50 font-bold px-6 py-3 rounded-xl shadow transition duration-200 text-sm whitespace-nowrap">
                📷 Scan Class QR
            </a>
        </div>
    </div>


    <!-- ================= TODAY'S SCHEDULE ================= -->
    <div class="mb-8">
        <div class="mb-4 flex items-center justify-between">
            <div>
                <h2 class="text-xl font-bold text-slate-900">
                    Today's Schedule
                </h2>
                <p class="text-sm text-slate-500">
                    Your teaching schedule for today
                </p>
            </div>
            <a href="{{ route('teacher.schedule') }}" class="text-sm font-semibold text-blue-600 hover:text-blue-700">
                View Full Schedule →
            </a>
        </div>

        @forelse($todaysSchedules as $sched)
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 mb-4">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-6">
                    <!-- TIME -->
                    <div class="flex items-center gap-6">
                        <div class="text-center min-w-[90px]">
                            <p class="text-3xl font-bold text-blue-600">
                                {{ \Carbon\Carbon::parse($sched->start_time)->format('H:i') }}
                            </p>
                            <p class="text-sm text-slate-500 font-medium">
                                Start
                            </p>
                        </div>

                        <div class="hidden sm:block w-px h-16 bg-slate-200"></div>

                        <!-- CLASS -->
                        <div>
                            <h3 class="text-lg font-semibold text-slate-900">
                                {{ $sched->classRoom?->name ?? 'Kelas' }}
                            </h3>
                            <p class="text-slate-500">
                                {{ $sched->subject?->name ?? 'Mata Pelajaran' }}
                            </p>
                            <p class="text-sm text-slate-400 mt-1">
                                📍 Room: {{ $sched->classRoom?->room ?? $sched->classRoom?->name ?? '-' }}
                            </p>
                            <p class="text-sm text-slate-400">
                                🕘 {{ \Carbon\Carbon::parse($sched->start_time)->format('H:i') }} - {{ \Carbon\Carbon::parse($sched->end_time)->format('H:i') }}
                            </p>
                        </div>
                    </div>

                    <!-- CARD INITIAL INFO BADGES (WITHOUT QR BUTTON) -->
                    <div class="flex items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700">
                            <span>🏫</span> {{ $sched->classRoom?->name ?? 'Kelas' }}
                        </span>
                        <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-semibold bg-blue-50 text-blue-700">
                            <span>🕒</span> {{ \Carbon\Carbon::parse($sched->start_time)->format('H:i') }} - {{ \Carbon\Carbon::parse($sched->end_time)->format('H:i') }}
                        </span>
                    </div>
                </div>
            </div>
        @empty
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-8 text-center">
                <div class="w-16 h-16 bg-blue-50 text-blue-600 rounded-full flex items-center justify-center text-3xl mx-auto mb-3">
                    📅
                </div>
                <h3 class="text-lg font-semibold text-slate-800">Tidak ada jadwal mengajar hari ini</h3>
                <p class="text-slate-500 text-sm mt-1 max-w-md mx-auto">
                    Anda tidak memiliki sesi kelas yang terjadwal untuk hari ini. Silakan periksa halaman jadwal lengkap.
                </p>
            </div>
        @endforelse
    </div>


    <!-- ================= STATISTICS ================= -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5 mb-8">

        <!-- TOTAL SESSIONS -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-slate-500">
                        Total Sessions
                    </p>
                    <p class="text-3xl font-bold text-slate-900 mt-2">
                        {{ $totalSessionsCount }}
                    </p>
                    <p class="text-sm text-slate-400 mt-1">
                        All Created Sessions
                    </p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-blue-50 flex items-center justify-center text-2xl">
                    👥
                </div>
            </div>
        </div>

        <!-- COMPLETED -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-slate-500">
                        Session Completed
                    </p>
                    <p class="text-3xl font-bold text-slate-900 mt-2">
                        {{ $completedSessionsCount }}
                    </p>
                    <p class="text-sm text-green-600 mt-1">
                        {{ $completionPercentage }}% Completion Rate
                    </p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-green-50 flex items-center justify-center text-2xl">
                    ✓
                </div>
            </div>
        </div>

        <!-- STUDENTS -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-slate-500">
                        Total Students
                    </p>
                    <p class="text-3xl font-bold text-slate-900 mt-2">
                        {{ $totalStudentsCount }}
                    </p>
                    <p class="text-sm text-slate-400 mt-1">
                        Across Assigned Classes
                    </p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-orange-50 flex items-center justify-center text-2xl">
                    👥
                </div>
            </div>
        </div>

        <!-- UPCOMING -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-slate-500">
                        Upcoming Classes
                    </p>
                    <p class="text-3xl font-bold text-slate-900 mt-2">
                        {{ $upcomingClassesCount }}
                    </p>
                    <p class="text-sm text-slate-400 mt-1">
                        Scheduled Today
                    </p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-purple-50 flex items-center justify-center text-2xl">
                    📅
                </div>
            </div>
        </div>

    </div>


    <!-- ================= RECENT SESSIONS ================= -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">

        <!-- HEADER -->
        <div class="p-6 border-b border-slate-200 flex items-center justify-between">
            <div>
                <h2 class="text-xl font-bold text-slate-900">
                    Recent Sessions
                </h2>
                <p class="text-sm text-slate-500 mt-1">
                    Your recently recorded teaching sessions
                </p>
            </div>

            <a href="{{ route('teacher.sessions') }}" class="text-blue-600 hover:text-blue-700 font-semibold text-sm">
                View All →
            </a>
        </div>

        @forelse($recentSessions as $session)
            <div class="p-5 border-b border-slate-100 hover:bg-slate-50 transition">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 rounded-xl bg-blue-50 flex items-center justify-center text-xl">
                            📚
                        </div>
                        <div>
                            <h3 class="font-semibold text-slate-900">
                                {{ $session->schedule?->classRoom?->name ?? 'Kelas' }}
                            </h3>
                            <p class="text-sm text-slate-500">
                                {{ $session->schedule?->subject?->name ?? 'Mata Pelajaran' }}
                            </p>
                        </div>
                    </div>

                    <div class="text-sm text-slate-500">
                        📅 {{ \Carbon\Carbon::parse($session->session_date)->format('d M Y') }}
                        <span class="mx-2">|</span>
                        {{ \Carbon\Carbon::parse($session->start_time)->format('H:i') }} - {{ $session->end_time ? \Carbon\Carbon::parse($session->end_time)->format('H:i') : 'Ongoing' }}
                    </div>

                    <div>
                        @if($session->status === 'completed' || $session->status === 'finished')
                            <span class="inline-flex items-center justify-center px-4 py-2 rounded-full bg-green-50 text-green-600 text-sm font-semibold">
                                Completed
                            </span>
                        @else
                            <span class="inline-flex items-center justify-center px-4 py-2 rounded-full bg-blue-50 text-blue-600 text-sm font-semibold">
                                Ongoing
                            </span>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="p-8 text-center text-slate-500">
                Belum ada riwayat sesi mengajar.
            </div>
        @endforelse

    </div>

</div>

@endsection