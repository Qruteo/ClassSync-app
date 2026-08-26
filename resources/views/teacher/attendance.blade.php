@extends('layouts.teacher')

@section('title', 'My Attendance | ClassSync')

@section('content')

<div class="max-w-7xl mx-auto space-y-8">

    <!-- HEADER -->
    <div>
        <h1 class="text-3xl font-bold text-slate-900">
            My Teaching Attendance
        </h1>
        <p class="text-slate-500 mt-2">
            Rekapitulasi kehadiran mengajar dan ketepatan waktu Anda dalam membuka sesi kelas.
        </p>
    </div>

    <!-- 3 MAIN STATISTIC CARDS -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">

        <!-- CARD 1: MASUK MENGAJAR -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">
                    Total Masuk Mengajar
                </p>
                <p class="text-3xl font-extrabold text-slate-900 mt-2">
                    {{ $totalMasukMengajar }} <span class="text-sm font-semibold text-slate-500">Sesi</span>
                </p>
                <p class="text-xs text-emerald-600 font-medium mt-1">
                    ✓ Sesi kelas berhasil dibuka & diajar
                </p>
            </div>
            <div class="w-14 h-14 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-2xl font-bold border border-emerald-100 shrink-0">
                📚
            </div>
        </div>

        <!-- CARD 2: TERLAMBAT MELEBIHI TOLERANSI -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">
                    Terlambat (>15m Toleransi)
                </p>
                <p class="text-3xl font-extrabold text-amber-600 mt-2">
                    {{ $totalTerlambatToleransi }} <span class="text-sm font-semibold text-slate-500">Kali</span>
                </p>
                <p class="text-xs text-amber-600 font-medium mt-1">
                    ⚠️ Membuka sesi >15 menit dari jadwal
                </p>
            </div>
            <div class="w-14 h-14 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center text-2xl font-bold border border-amber-100 shrink-0">
                ⏰
            </div>
        </div>

        <!-- CARD 3: TIDAK MASUK SAMA SEKALI -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">
                    Tidak Masuk Sama Sekali
                </p>
                <p class="text-3xl font-extrabold text-rose-600 mt-2">
                    {{ $totalTidakMasuk }} <span class="text-sm font-semibold text-slate-500">Sesi</span>
                </p>
                <p class="text-xs text-rose-500 font-medium mt-1">
                    🚫 Jadwal terlewat tanpa sesi kelas
                </p>
            </div>
            <div class="w-14 h-14 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center text-2xl font-bold border border-rose-100 shrink-0">
                ❌
            </div>
        </div>

    </div>

    <!-- REKAP TABLE -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">

        <div class="p-6 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h2 class="font-bold text-xl text-slate-900">
                    Riwayat Kehadiran Mengajar
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Daftar seluruh sesi kelas yang Anda buka beserta catatan ketepatan waktu
                </p>
            </div>
            <span class="px-3.5 py-1.5 rounded-full text-xs font-bold bg-blue-50 text-blue-700 border border-blue-100 self-start sm:self-auto">
                Total Sesi: {{ $sessions->count() }}
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-500 uppercase tracking-wider">
                        <th class="px-6 py-4">Tanggal & Waktu Sesi</th>
                        <th class="px-6 py-4">Kelas & Mata Pelajaran</th>
                        <th class="px-6 py-4">Ketepatan Waktu Guru</th>
                        <th class="px-6 py-4">Presensi Siswa</th>
                        <th class="px-6 py-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 text-sm">
                    @forelse($sessions as $session)
                        @php
                            $attCount = $session->attendances->count();
                            $hadirCount = $session->attendances->whereIn('status', ['hadir', 'present'])->count();

                            // Hitung keterlambatan guru jika ada jadwal
                            $sessionDateStr = \Carbon\Carbon::parse($session->session_date)->toDateString();
                            $actualStartTime = \Carbon\Carbon::parse($sessionDateStr . ' ' . \Carbon\Carbon::parse($session->start_time)->format('H:i:s'));
                            $schedStartWithTolerance = $session->schedule ? \Carbon\Carbon::parse($sessionDateStr . ' ' . $session->schedule->start_time)->addMinutes(15) : null;

                            $isLate = $schedStartWithTolerance ? $actualStartTime->greaterThan($schedStartWithTolerance) : false;
                        @endphp
                        <tr class="hover:bg-slate-50 transition">
                            <td class="px-6 py-4 font-medium text-slate-900">
                                {{ \Carbon\Carbon::parse($session->session_date)->format('d M Y') }}
                                <span class="block text-xs text-slate-400 font-normal mt-0.5">
                                    Buka Sesi: {{ \Carbon\Carbon::parse($session->start_time)->format('H:i') }} WIB
                                </span>
                            </td>

                            <td class="px-6 py-4">
                                <span class="font-semibold text-slate-800">{{ $session->schedule?->classRoom?->name ?? 'Kelas' }}</span>
                                <span class="block text-xs text-slate-500">{{ $session->schedule?->subject?->name ?? 'Mata Pelajaran' }}</span>
                            </td>

                            <td class="px-6 py-4">
                                @if($isLate)
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-50 text-amber-700 font-semibold text-xs border border-amber-200">
                                        ⚠️ Terlambat (>15m)
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 font-semibold text-xs border border-emerald-200">
                                        ✓ Tepat Waktu
                                    </span>
                                @endif
                            </td>

                            <td class="px-6 py-4">
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-blue-50 text-blue-700 font-medium text-xs">
                                    👥 {{ $hadirCount }} Siswa Hadir
                                </span>
                            </td>

                            <td class="px-6 py-4 text-right">
                                <a href="{{ route('teacher.session', $session->id) }}" class="inline-flex items-center gap-1 text-blue-600 hover:text-blue-700 font-semibold text-xs mr-3">
                                    Detail →
                                </a>
                                <a href="{{ route('teacher.session.export', $session->id) }}" class="inline-flex items-center gap-1 text-slate-600 hover:text-slate-900 font-medium text-xs bg-slate-100 hover:bg-slate-200 px-3 py-1.5 rounded-lg transition">
                                    📥 CSV
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-slate-500">
                                <div class="w-12 h-12 rounded-xl bg-slate-100 text-slate-400 text-2xl flex items-center justify-center mx-auto mb-2">
                                    📋
                                </div>
                                <p class="font-semibold text-slate-700">Belum ada riwayat presensi mengajar</p>
                                <p class="text-xs text-slate-400 mt-1">Sesi mengajar yang Anda buka akan tercatat di sini.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

    </div>

</div>

@endsection