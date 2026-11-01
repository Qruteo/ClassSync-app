@extends('layouts.teacher')

@section('title', 'My Sessions | ClassSync')

@section('page-title', 'My Sessions')

@section('content')

<div class="max-w-7xl mx-auto space-y-6">

    <div>
        <h1 class="text-3xl font-bold text-slate-900">
            My Teaching Sessions
        </h1>
        <p class="mt-1 text-sm text-slate-500">
            Daftar seluruh riwayat sesi mengajar yang telah Anda buka dan materi pembelajaran yang diajarkan.
        </p>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">

        <div class="px-6 py-5 border-b border-slate-200 flex items-center justify-between">
            <div>
                <h2 class="text-lg font-bold text-slate-900">
                    Riwayat Sesi Mengajar
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Informasi kelas, mata pelajaran, materi, dan status submit sesi.
                </p>
            </div>
            <span class="px-3 py-1 rounded-full text-xs font-bold bg-blue-50 text-blue-700 border border-blue-100">
                Total Sesi: {{ $sessions->count() }}
            </span>
        </div>

        <form method="GET" action="{{ route('teacher.sessions') }}" class="p-6 border-b border-slate-200 bg-slate-50">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-3">
                <input
                    type="search"
                    name="search"
                    value="{{ $filters['search'] ?? '' }}"
                    placeholder="Cari kelas, ruangan, mapel, tanggal..."
                    class="lg:col-span-2 rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500"
                >
                <select name="class_id" class="rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                    <option value="">Semua Kelas</option>
                    @foreach($classes as $class)
                        <option value="{{ $class->id }}" @selected(($filters['class_id'] ?? '') == $class->id)>{{ $class->name }}</option>
                    @endforeach
                </select>
                <select name="subject_id" class="rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                    <option value="">Semua Mata Pelajaran</option>
                    @foreach($subjects as $subject)
                        <option value="{{ $subject->id }}" @selected(($filters['subject_id'] ?? '') == $subject->id)>{{ $subject->name }}</option>
                    @endforeach
                </select>
                <select name="status" class="rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                    <option value="">Semua Status</option>
                    <option value="ongoing" @selected(($filters['status'] ?? '') === 'ongoing')>Ongoing</option>
                    <option value="completed" @selected(($filters['status'] ?? '') === 'completed')>Completed</option>
                </select>
            </div>
            <div class="flex flex-col sm:flex-row gap-3 mt-3">
                <label class="flex-1 text-xs font-semibold text-slate-500">
                    Dari tanggal
                    <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                </label>
                <label class="flex-1 text-xs font-semibold text-slate-500">
                    Sampai tanggal
                    <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                </label>
                <div class="flex items-end gap-2">
                    <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Filter</button>
                    <a href="{{ route('teacher.sessions') }}" class="rounded-lg bg-white px-4 py-2 text-sm font-semibold text-slate-600 border border-slate-300 hover:bg-slate-100">Reset</a>
                </div>
            </div>
        </form>

        @if($sessions->isEmpty())

            <div class="px-6 py-16 text-center">
                <div class="w-16 h-16 rounded-2xl bg-slate-100 flex items-center justify-center text-3xl mx-auto mb-3">
                    📚
                </div>
                <h3 class="text-base font-bold text-slate-800">
                    Belum ada sesi mengajar
                </h3>
                <p class="mt-1 text-xs text-slate-500">
                    Sesi mengajar yang Anda scan dan buka akan tampil di sini.
                </p>
            </div>

        @else

            <div class="overflow-x-auto">

                <table class="w-full text-left border-collapse">

                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-500 uppercase tracking-wider">
                            <th class="px-6 py-4">Tanggal & Waktu Sesi</th>
                            <th class="px-6 py-4">Kelas & Ruangan</th>
                            <th class="px-6 py-4">Mata Pelajaran</th>
                            <th class="px-6 py-4">Presensi Siswa</th>
                            <th class="px-6 py-4">Materi Pembelajaran</th>
                            <th class="px-6 py-4">Waktu Submit</th>
                            <th class="px-6 py-4">Status</th>
                            <th class="px-6 py-4 text-right">Aksi</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-200 text-sm">

                        @foreach($sessions as $session)
                            @php
                                $attendanceCount = $session->attendances->count();
                                $notRecordedCount = max(0, ($session->schedule?->classRoom?->students?->count() ?? 0) - $attendanceCount);
                            @endphp

                            <tr class="hover:bg-slate-50 transition">

                                {{-- TANGGAL & START --}}
                                <td class="px-6 py-4 font-medium text-slate-900">
                                    {{ \Carbon\Carbon::parse($session->session_date)->format('d M Y') }}
                                    <span class="block text-xs text-slate-400 font-normal mt-0.5">
                                        Buka: {{ \Carbon\Carbon::parse($session->start_time)->format('H:i') }} WIB
                                    </span>
                                </td>

                                {{-- KELAS --}}
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="font-bold text-slate-800">
                                        {{ $session->schedule?->classRoom?->name ?? '-' }}
                                    </div>
                                    <div class="text-xs text-slate-500">
                                        {{ $session->schedule?->classRoom?->room ?? '-' }}
                                    </div>
                                </td>

                                {{-- MAPEL --}}
                                <td class="px-6 py-4 font-medium text-slate-700">
                                    {{ $session->schedule?->subject?->name ?? '-' }}
                                </td>

                                <td class="px-6 py-4">
                                    <span class="font-semibold text-emerald-700">{{ $attendanceCount }} tercatat</span>
                                    <span class="block text-xs {{ $notRecordedCount ? 'text-rose-600' : 'text-slate-400' }}">
                                        {{ $notRecordedCount }} tidak absen
                                    </span>
                                </td>

                                {{-- MATERI PEMBELAJARAN --}}
                                <td class="px-6 py-4">
                                    @if($session->material)
                                        <span class="font-semibold text-slate-800 block max-w-xs truncate" title="{{ $session->material }}">
                                            {{ $session->material }}
                                        </span>
                                    @else
                                        <span class="text-slate-400 italic text-xs">Belum diisi</span>
                                    @endif
                                </td>

                                {{-- WAKTU SUBMIT --}}
                                <td class="px-6 py-4">
                                    @if($session->end_time && $session->status === 'completed')
                                        <span class="inline-block whitespace-nowrap font-semibold text-emerald-700 bg-emerald-50 px-2.5 py-1 rounded-lg text-xs border border-emerald-200">
                                            {{ \Carbon\Carbon::parse($session->end_time)->format('H:i:s') }} WIB
                                        </span>
                                    @else
                                        <span class="text-amber-600 text-xs font-semibold bg-amber-50 px-2.5 py-1 rounded-lg border border-amber-200">
                                            Belum Submit
                                        </span>
                                    @endif
                                </td>

                                {{-- STATUS --}}
                                <td class="px-6 py-4 whitespace-nowrap">
                                    @if($session->status === 'ongoing')
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                                            Ongoing
                                        </span>
                                    @elseif($session->status === 'completed')
                                        <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-bold bg-blue-50 text-blue-700 border border-blue-200">
                                            ✓ Submited
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-600">
                                            {{ ucfirst($session->status ?? 'Unknown') }}
                                        </span>
                                    @endif
                                </td>

                                {{-- AKSI --}}
                                <td class="px-6 py-4 text-right whitespace-nowrap">
                                    <a
                                        href="{{ route('teacher.session', ['classSession' => $session->id]) }}"
                                        class="inline-flex items-center gap-1 text-blue-600 hover:text-blue-700 font-bold text-xs bg-blue-50 hover:bg-blue-100 px-3 py-1.5 rounded-lg transition"
                                    >
                                        Detail →
                                    </a>
                                </td>

                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>

        @endif

    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-rose-200 overflow-hidden">
        <div class="px-6 py-5 border-b border-rose-100 bg-rose-50">
            <h2 class="text-lg font-bold text-rose-900">Data Guru Tidak Masuk Sama Sekali</h2>
            <p class="text-xs text-rose-700 mt-0.5">Riwayat seluruh jadwal yang sudah berakhir tanpa sesi mengajar.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-500 uppercase tracking-wider">
                        <th class="px-6 py-4">Hari / Tanggal</th>
                        <th class="px-6 py-4">Kelas & Ruangan</th>
                        <th class="px-6 py-4">Mata Pelajaran</th>
                        <th class="px-6 py-4">Jadwal</th>
                        <th class="px-6 py-4">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 text-sm">
                    @forelse($missedSchedules as $schedule)
                        <tr>
                            <td class="px-6 py-4">
                                {{ $schedule->missed_date->format('d M Y') }}
                                <span class="block text-xs text-slate-400">{{ $schedule->day }}</span>
                            </td>
                            <td class="px-6 py-4">
                                <span class="font-semibold text-slate-800">{{ $schedule->classRoom?->name ?? '-' }}</span>
                                <span class="block text-xs text-slate-500">{{ $schedule->classRoom?->room ?? '-' }}</span>
                            </td>
                            <td class="px-6 py-4 font-medium text-slate-700">{{ $schedule->subject?->name ?? '-' }}</td>
                            <td class="px-6 py-4">{{ \Carbon\Carbon::parse($schedule->start_time)->format('H:i') }} - {{ \Carbon\Carbon::parse($schedule->end_time)->format('H:i') }} WIB</td>
                            <td class="px-6 py-4">
                                <span class="inline-flex px-3 py-1 rounded-full bg-rose-100 text-rose-700 border border-rose-200 text-xs font-bold">
                                    Tidak Masuk
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-6 py-10 text-center text-slate-500">Tidak ada riwayat jadwal terlewat sesuai filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>

@endsection