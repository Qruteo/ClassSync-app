@extends('layouts.admin')

@section('page-title', 'Dashboard Admin')

@section('content')

    <!-- Welcome -->
    <div class="bg-gradient-to-r from-blue-600 to-indigo-600
                rounded-2xl p-7 text-white shadow-lg mb-7">

        <h1 class="text-3xl font-bold">
            Selamat Datang, {{ Auth::user()->name }} 👋
        </h1>

        <p class="mt-2 text-blue-100">
            Kelola seluruh data ClassSync melalui dashboard admin.
        </p>

    </div>


    <!-- STATISTICS -->
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-6 mb-7">

        <!-- Siswa -->
        <div class="bg-white rounded-xl border border-gray-100
                    shadow-sm p-6">

            <div class="flex items-center justify-between">

                <div>

                    <p class="text-sm text-gray-500">
                        Total Siswa
                    </p>

                    <p class="text-3xl font-bold">
    {{ $totalSiswa }}
</p>

                    <p class="text-xs text-green-600 mt-2">
                        Data siswa terdaftar
                    </p>

                </div>

                <div class="w-12 h-12 rounded-xl bg-blue-100
                            flex items-center justify-center text-2xl">
                    👨‍🎓
                </div>

            </div>

        </div>


        <!-- Guru -->
        <div class="bg-white rounded-xl border border-gray-100
                    shadow-sm p-6">

            <div class="flex items-center justify-between">

                <div>

                    <p class="text-sm text-gray-500">
                        Total Guru
                    </p>

                    <p class="text-3xl font-bold">
    {{ $totalGuru }}
</p>

                    <p class="text-xs text-green-600 mt-2">
                        Guru aktif
                    </p>

                </div>

                <div class="w-12 h-12 rounded-xl bg-green-100
                            flex items-center justify-center text-2xl">
                    👩‍🏫
                </div>

            </div>

        </div>


        <!-- Kelas -->
        <div class="bg-white rounded-xl border border-gray-100
                    shadow-sm p-6">

            <div class="flex items-center justify-between">

                <div>

                    <p class="text-sm text-gray-500">
                        Total Kelas
                    </p>

                   <p class="text-3xl font-bold">
    {{ $totalKelas }}
</p>

                    <p class="text-xs text-green-600 mt-2">
                        Kelas aktif
                    </p>

                </div>

                <div class="w-12 h-12 rounded-xl bg-purple-100
                            flex items-center justify-center text-2xl">
                    🏫
                </div>

            </div>

        </div>


        <!-- Mata Pelajaran -->
        <div class="bg-white rounded-xl border border-gray-100
                    shadow-sm p-6">

            <div class="flex items-center justify-between">

                <div>

                    <p class="text-sm text-gray-500">
                        Mata Pelajaran
                    </p>

                    <p class="text-3xl font-bold">
    {{ $totalMataPelajaran }}
</p>

                    <p class="text-xs text-green-600 mt-2">
                        Mata pelajaran tersedia
                    </p>

                </div>

                <div class="w-12 h-12 rounded-xl bg-yellow-100
                            flex items-center justify-center text-2xl">
                    📚
                </div>

            </div>

        </div>

    </div>


    <!-- MENU ADMINISTRASI -->
    <div class="bg-white rounded-xl border border-gray-100
                shadow-sm overflow-hidden">

        <div class="p-6 border-b border-gray-100">

            <h2 class="text-xl font-bold text-gray-900">
                Menu Administrasi
            </h2>

            <p class="text-sm text-gray-500 mt-1">
                Kelola data utama sistem ClassSync.
            </p>

        </div>


        <div class="p-6">

            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-5">


                <!-- Siswa -->
                <a href="{{ route('admin.siswa') }}"
                   class="border border-gray-200 rounded-xl p-5
                          hover:border-blue-500 hover:shadow-md
                          transition">

                    <div class="text-3xl mb-3">
                        👨‍🎓
                    </div>

                    <h3 class="font-semibold text-gray-900">
                        Data Siswa
                    </h3>

                    <p class="text-sm text-gray-500 mt-1">
                        Kelola data siswa
                    </p>

                </a>


                <!-- Guru -->
                <a href="{{ route('admin.guru') }}"
                   class="border border-gray-200 rounded-xl p-5
                          hover:border-blue-500 hover:shadow-md
                          transition">

                    <div class="text-3xl mb-3">
                        👩‍🏫
                    </div>

                    <h3 class="font-semibold text-gray-900">
                        Data Guru
                    </h3>

                    <p class="text-sm text-gray-500 mt-1">
                        Kelola data guru
                    </p>

                </a>


                <!-- Kelas -->
                <a href="{{ route('admin.kelas') }}"
                   class="border border-gray-200 rounded-xl p-5
                          hover:border-blue-500 hover:shadow-md
                          transition">

                    <div class="text-3xl mb-3">
                        🏫
                    </div>

                    <h3 class="font-semibold text-gray-900">
                        Data Kelas
                    </h3>

                    <p class="text-sm text-gray-500 mt-1">
                        Kelola data kelas
                    </p>

                </a>


                <!-- Mata Pelajaran -->
                <a href="{{ route('admin.mata-pelajaran') }}"
                   class="border border-gray-200 rounded-xl p-5
                          hover:border-blue-500 hover:shadow-md
                          transition">

                    <div class="text-3xl mb-3">
                        📚
                    </div>

                    <h3 class="font-semibold text-gray-900">
                        Mata Pelajaran
                    </h3>

                    <p class="text-sm text-gray-500 mt-1">
                        Kelola mata pelajaran
                    </p>

                </a>


                <!-- Jadwal -->
                <a href="{{ route('admin.jadwal') }}"
                   class="border border-gray-200 rounded-xl p-5
                          hover:border-blue-500 hover:shadow-md
                          transition">

                    <div class="text-3xl mb-3">
                        🗓️
                    </div>

                    <h3 class="font-semibold text-gray-900">
                        Jadwal
                    </h3>

                    <p class="text-sm text-gray-500 mt-1">
                        Kelola jadwal pelajaran
                    </p>

                </a>


                <!-- Monitoring Guru -->
                <a href="{{ route('admin.monitoring') }}"
                   class="border border-gray-200 rounded-xl p-5
                          hover:border-blue-500 hover:shadow-md
                          transition">

                    <div class="text-3xl mb-3">
                        📡
                    </div>

                    <h3 class="font-semibold text-gray-900">
                        Monitoring Guru
                    </h3>

                    <p class="text-sm text-gray-500 mt-1">
                        Pantau aktivitas mengajar guru
                    </p>

                </a>


                <!-- Monitoring Presensi Siswa -->
                <a href="{{ route('admin.absensi') }}"
                   class="border border-gray-200 rounded-xl p-5
                          hover:border-blue-500 hover:shadow-md
                          transition">

                    <div class="text-3xl mb-3">
                        📊
                    </div>

                    <h3 class="font-semibold text-gray-900">
                        Monitoring Presensi Siswa
                    </h3>

                    <p class="text-sm text-gray-500 mt-1">
                        Pantau kehadiran siswa
                    </p>

                </a>


                <!-- Import Data -->
                <a href="{{ route('admin.import.index') }}"
                   class="border border-gray-200 rounded-xl p-5
                          hover:border-blue-500 hover:shadow-md
                          transition">

                    <div class="text-3xl mb-3">
                        📤
                    </div>

                    <h3 class="font-semibold text-gray-900">
                        Import Data
                    </h3>

                    <p class="text-sm text-gray-500 mt-1">
                        Masukkan data dari file
                    </p>

                </a>


                <!-- Export Data -->
                <a href="{{ route('admin.export') }}"
                   class="border border-gray-200 rounded-xl p-5
                          hover:border-blue-500 hover:shadow-md
                          transition">

                    <div class="text-3xl mb-3">
                        📥
                    </div>

                    <h3 class="font-semibold text-gray-900">
                        Export Data
                    </h3>

                    <p class="text-sm text-gray-500 mt-1">
                        Unduh data ClassSync
                    </p>

                </a>

            </div>

        </div>

    </div>

@endsection