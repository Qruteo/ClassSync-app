@extends('layouts.admin')

@section('title', 'Dashboard Superadmin | ClassSync')
@section('page-title', 'Dashboard Superadmin')

@section('content')
    @php
        $overviewCards = [
            [
                'label' => 'Sekolah',
                'value' => $totalSchools ?? null,
                'detail' => 'Sekolah dalam sistem',
                'icon' => '🏫',
                'iconClass' => 'bg-blue-50 text-blue-600',
            ],
            [
                'label' => 'Admin',
                'value' => $totalAdmins ?? null,
                'detail' => 'Akun administrator',
                'icon' => '🛡️',
                'iconClass' => 'bg-indigo-50 text-indigo-600',
            ],
            [
                'label' => 'Guru',
                'value' => $totalTeachers ?? $totalGuru ?? null,
                'detail' => 'Akun guru',
                'icon' => '👩‍🏫',
                'iconClass' => 'bg-emerald-50 text-emerald-600',
            ],
            [
                'label' => 'Siswa',
                'value' => $totalStudents ?? $totalSiswa ?? null,
                'detail' => 'Akun siswa',
                'icon' => '🎓',
                'iconClass' => 'bg-amber-50 text-amber-600',
            ],
            [
                'label' => 'Kelas',
                'value' => $totalClasses ?? $totalKelas ?? null,
                'detail' => 'Kelas terdaftar',
                'icon' => '📚',
                'iconClass' => 'bg-violet-50 text-violet-600',
            ],
            [
                'label' => 'Mata pelajaran',
                'value' => $totalSubjects ?? $totalMataPelajaran ?? null,
                'detail' => 'Mata pelajaran terdaftar',
                'icon' => '📖',
                'iconClass' => 'bg-rose-50 text-rose-600',
            ],
        ];

        $managementLinks = [
            ['label' => 'Data siswa', 'description' => 'Kelola akun dan data siswa.', 'route' => 'admin.siswa', 'icon' => '🎓'],
            ['label' => 'Data guru', 'description' => 'Kelola akun dan data guru.', 'route' => 'admin.guru', 'icon' => '👩‍🏫'],
            ['label' => 'Data kelas', 'description' => 'Kelola kelas dan keanggotaan.', 'route' => 'admin.kelas', 'icon' => '🏫'],
            ['label' => 'Mata pelajaran', 'description' => 'Kelola daftar mata pelajaran.', 'route' => 'admin.mata-pelajaran', 'icon' => '📚'],
            ['label' => 'Jadwal', 'description' => 'Kelola jadwal pembelajaran.', 'route' => 'admin.jadwal', 'icon' => '🗓️'],
            ['label' => 'Monitoring guru', 'description' => 'Pantau aktivitas mengajar.', 'route' => 'admin.monitoring', 'icon' => '📡'],
            ['label' => 'Presensi siswa', 'description' => 'Pantau data kehadiran siswa.', 'route' => 'admin.absensi', 'icon' => '📊'],
            ['label' => 'Import data', 'description' => 'Masukkan data dari file.', 'route' => 'admin.import.index', 'icon' => '📤'],
            ['label' => 'Export data', 'description' => 'Unduh data yang tersedia.', 'route' => 'admin.export', 'icon' => '📥'],
        ];
    @endphp

    <div class="space-y-6">
        <section class="overflow-hidden rounded-2xl bg-gradient-to-r from-blue-700 via-indigo-700 to-violet-700 p-6 text-white shadow-sm sm:p-8">
            <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-sm font-semibold uppercase tracking-wider text-blue-100">Ringkasan lintas sekolah</p>
                    <h1 class="mt-2 text-2xl font-bold sm:text-3xl">
                        Selamat datang, {{ Auth::user()->name ?? 'Superadmin' }}
                    </h1>
                    <p class="mt-2 max-w-2xl text-sm text-blue-100 sm:text-base">
                        Pantau ringkasan ClassSync dan buka area administrasi yang tersedia.
                    </p>
                </div>
                <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-white/15 text-3xl" aria-hidden="true">
                    🌐
                </div>
            </div>
        </section>

        <section aria-labelledby="overview-heading">
            <div class="mb-4">
                <h2 id="overview-heading" class="text-lg font-bold text-slate-900">Ikhtisar sistem</h2>
                <p class="mt-1 text-sm text-slate-500">Angka akan tampil saat data ringkasan tersedia.</p>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($overviewCards as $card)
                    <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                        <div class="flex items-start justify-between gap-4">
                            <div class="min-w-0">
                                <p class="text-sm font-medium text-slate-500">{{ $card['label'] }}</p>
                                <p class="mt-2 break-words text-3xl font-bold text-slate-900">
                                    {{ $card['value'] === null ? '—' : number_format((int) $card['value']) }}
                                </p>
                                <p class="mt-1 text-xs text-slate-500">{{ $card['detail'] }}</p>
                            </div>
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl {{ $card['iconClass'] }} text-xl" aria-hidden="true">
                                {{ $card['icon'] }}
                            </span>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="schools-heading">
            <div class="border-b border-slate-200 px-5 py-4 sm:px-6">
                <h2 id="schools-heading" class="text-lg font-bold text-slate-900">Data sekolah</h2>
                <p class="mt-1 text-sm text-slate-500">Identitas sekolah ditampilkan menggunakan ID yang disediakan sistem.</p>
            </div>
            @if (!empty($schools) && count($schools) > 0)
                <ul class="divide-y divide-slate-100">
                    @foreach ($schools as $school)
                        <li class="flex items-center justify-between gap-4 px-5 py-4 sm:px-6">
                            <span class="text-sm font-medium text-slate-700">Sekolah ID</span>
                            <span class="rounded-lg bg-slate-100 px-3 py-1 text-sm font-semibold text-slate-800">
                                {{ data_get($school, 'id', '—') }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            @else
                <div class="px-5 py-10 text-center sm:px-6">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-xl" aria-hidden="true">🏫</div>
                    <p class="mt-3 font-semibold text-slate-800">Belum ada data sekolah untuk ditampilkan</p>
                    <p class="mx-auto mt-1 max-w-md text-sm text-slate-500">
                        Ringkasan akan muncul setelah backend menyediakan data. Tidak ada nama atau data sekolah yang dibuat-buat.
                    </p>
                </div>
            @endif
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="management-heading">
            <div class="border-b border-slate-200 px-5 py-4 sm:px-6">
                <h2 id="management-heading" class="text-lg font-bold text-slate-900">Navigasi administrasi</h2>
                <p class="mt-1 text-sm text-slate-500">Buka modul pengelolaan dan pemantauan yang tersedia.</p>
            </div>
            <div class="grid grid-cols-1 gap-3 p-5 sm:grid-cols-2 sm:p-6 xl:grid-cols-3">
                @foreach ($managementLinks as $link)
                    <a href="{{ route($link['route']) }}" class="group flex min-w-0 items-start gap-3 rounded-xl border border-slate-200 p-4 transition hover:border-blue-300 hover:bg-blue-50/50 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-xl group-hover:bg-white" aria-hidden="true">
                            {{ $link['icon'] }}
                        </span>
                        <span class="min-w-0">
                            <span class="block font-semibold text-slate-900">{{ $link['label'] }}</span>
                            <span class="mt-1 block text-sm text-slate-500">{{ $link['description'] }}</span>
                        </span>
                        <span class="ml-auto shrink-0 text-slate-400 transition group-hover:translate-x-0.5 group-hover:text-blue-600" aria-hidden="true">→</span>
                    </a>
                @endforeach
            </div>
        </section>
    </div>
@endsection
