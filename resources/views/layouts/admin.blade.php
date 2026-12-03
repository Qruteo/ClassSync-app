<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @include('partials.pwa-head')

    <title>
        @yield('title', 'ClassSync - Admin')
    </title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @php
        $currentUser = auth()->user();
        $currentSchool = $currentUser && method_exists($currentUser, 'school')
            ? $currentUser->school
            : null;
        $schoolName = data_get($currentSchool, 'name');
        $schoolLogo = data_get($currentSchool, 'logo_url');
    @endphp

    <style>
        body {
            font-family: Inter, ui-sans-serif, system-ui, sans-serif;
        }

        .sidebar-link {
            transition: all 0.2s ease;
        }

        .sidebar-link:hover {
            background-color: #f1f5f9;
            color: #1e40af;
        }

        .sidebar-link.active {
            background: linear-gradient(135deg, #2563eb, #315bea);
            color: white;
            box-shadow: 0 4px 10px rgba(37, 99, 235, 0.18);
        }

        @media (min-width: 1024px) {
            #sidebar.sidebar-closed {
                margin-left: -16rem;
                transform: translateX(-100%);
            }
        }
    </style>

    @stack('styles')
</head>

<body class="bg-slate-100 text-slate-800 antialiased">

<div class="min-h-screen flex relative">

    <!-- BACKDROP OVERLAY FOR MOBILE -->
    <div
        id="sidebar-backdrop"
        onclick="toggleSidebar()"
        class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-40 lg:hidden hidden transition-opacity">
    </div>

    <!-- ================================================= -->
    <!-- SIDEBAR -->
    <!-- ================================================= -->
    <aside
        id="sidebar"
        class="fixed lg:sticky lg:top-0 h-screen z-50
               w-64 bg-white border-r border-slate-200
               transform -translate-x-full lg:translate-x-0
               transition-transform duration-300 ease-in-out flex flex-col justify-between shrink-0">

        <div class="flex-1 flex flex-col min-h-0">
            <!-- ================= LOGO ================= -->
            <div class="h-20 flex items-center justify-between px-5 border-b border-slate-200 shrink-0">
                <button
                    type="button"
                    onclick="toggleSidebar()"
                    aria-label="Tutup sidebar"
                    class="w-9 h-9 rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-700 flex items-center justify-center transition">
                    <span class="text-lg leading-none">&lt;&lt;</span>
                </button>
                <a href="{{ route('admin.dashboard') }}" class="flex items-center">
                    <img
                        src="{{ asset('images/classsync-logo.png') }}"
                        alt="ClassSync Admin"
                        class="w-48 h-14 object-contain"
                        onerror="this.onerror=null; this.src=''; this.insertAdjacentHTML('beforebegin', '<div class=\'flex items-center gap-3\'><div class=\'w-9 h-9 rounded-xl bg-blue-600 flex items-center justify-center text-white font-bold text-lg shadow-md\'>C</div><div><span class=\'text-lg font-bold text-slate-900\'>Class<span class=\'text-blue-600\'>Sync</span></span><span class=\'block text-[10px] font-semibold text-blue-600 tracking-wider uppercase\'>Admin Panel</span></div></div>'); this.remove();"
                        >
                    </a>
            </div>

            <!-- ================= NAVIGATION ================= -->
            <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto">

                <!-- DASHBOARD -->
                <a
                    href="{{ route('admin.dashboard') }}"
                    class="sidebar-link {{ request()->routeIs('admin.dashboard', 'admin.dashboard.alt') ? 'active' : '' }} flex items-center gap-3 px-4 py-3 rounded-xl font-medium text-sm">
                    <span class="text-xl">🏠</span>
                    <span>Dashboard</span>
                </a>

                <!-- DATA SISWA -->
                <a
                    href="{{ route('admin.siswa') }}"
                    class="sidebar-link {{ request()->routeIs('admin.siswa*') ? 'active' : '' }} flex items-center gap-3 px-4 py-3 rounded-xl font-medium text-sm">
                    <span class="text-xl">👨‍🎓</span>
                    <span>Data Siswa</span>
                </a>

                <!-- DATA GURU -->
                <a
                    href="{{ route('admin.guru') }}"
                    class="sidebar-link {{ request()->routeIs('admin.guru*') ? 'active' : '' }} flex items-center gap-3 px-4 py-3 rounded-xl font-medium text-sm">
                    <span class="text-xl">👩‍🏫</span>
                    <span>Data Guru</span>
                </a>

                <!-- DATA KELAS -->
                <a
                    href="{{ route('admin.kelas') }}"
                    class="sidebar-link {{ request()->routeIs('admin.kelas*') ? 'active' : '' }} flex items-center gap-3 px-4 py-3 rounded-xl font-medium text-sm">
                    <span class="text-xl">🏫</span>
                    <span>Data Kelas</span>
                </a>

                <!-- MATA PELAJARAN -->
                <a
                    href="{{ route('admin.mata-pelajaran') }}"
                    class="sidebar-link {{ request()->routeIs('admin.mata-pelajaran*') ? 'active' : '' }} flex items-center gap-3 px-4 py-3 rounded-xl font-medium text-sm">
                    <span class="text-xl">📚</span>
                    <span>Mata Pelajaran</span>
                </a>

                <!-- JADWAL -->
                <a
                    href="{{ route('admin.jadwal') }}"
                    class="sidebar-link {{ request()->routeIs('admin.jadwal*') ? 'active' : '' }} flex items-center gap-3 px-4 py-3 rounded-xl font-medium text-sm">
                    <span class="text-xl">🗓️</span>
                    <span>Jadwal</span>
                </a>

                <!-- MONITORING GURU -->
                <a
                    href="{{ route('admin.monitoring') }}"
                    class="sidebar-link {{ request()->routeIs('admin.monitoring*') ? 'active' : '' }} flex items-center gap-3 px-4 py-3 rounded-xl font-medium text-sm">
                    <span class="text-xl">📡</span>
                    <span>Monitoring Guru</span>
                </a>

                <!-- MONITORING PRESENSI SISWA -->
                <a
                    href="{{ route('admin.absensi') }}"
                    class="sidebar-link {{ request()->routeIs('admin.absensi*') ? 'active' : '' }} flex items-center gap-3 px-4 py-3 rounded-xl font-medium text-sm">
                    <span class="text-xl">📊</span>
                    <span>Monitoring Presensi Siswa</span>
                </a>

                <!-- IMPORT DATA -->
                <a
                    href="{{ route('admin.import.index') }}"
                    class="sidebar-link {{ request()->routeIs('admin.import*') ? 'active' : '' }} flex items-center gap-3 px-4 py-3 rounded-xl font-medium text-sm">
                    <span class="text-xl">📤</span>
                    <span>Import Data</span>
                </a>

                <!-- EXPORT DATA -->
                <a
                    href="{{ route('admin.export') }}"
                    class="sidebar-link {{ request()->routeIs('admin.export*') ? 'active' : '' }} flex items-center gap-3 px-4 py-3 rounded-xl font-medium text-sm">
                    <span class="text-xl">📥</span>
                    <span>Export Data</span>
                </a>

            </nav>
        </div>

        <!-- ================= LOGOUT FIXED AT BOTTOM LEFT ================= -->
        <div class="p-4 border-t border-slate-200 shrink-0 bg-white">
            @include('partials.pwa-install-button')
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button
                    type="submit"
                    class="w-full flex items-center gap-3 px-4 py-3 rounded-xl text-slate-600 hover:bg-red-50 hover:text-red-600 font-medium text-sm transition">
                    <span class="text-xl">🚪</span>
                    <span>Logout</span>
                </button>
            </form>
        </div>

    </aside>


    <!-- ================================================= -->
    <!-- MAIN CONTENT -->
    <!-- ================================================= -->
    <div class="flex-1 min-w-0 flex flex-col">

        <!-- ================= TOPBAR ================= -->
        <header class="h-16 bg-white border-b border-slate-200 flex items-center justify-between px-4 lg:px-8 sticky top-0 z-30 shadow-sm shrink-0">

            <div class="flex items-center gap-3">
                <!-- MOBILE MENU BUTTON -->
                <button
                    onclick="toggleSidebar()"
                    aria-label="Buka atau tutup sidebar"
                    class="w-10 h-10 rounded-xl bg-slate-100 text-slate-700 hover:bg-slate-200 flex items-center justify-center text-lg font-bold transition">
                    ☰
                </button>

                <!-- PAGE TITLE -->
                <div>
                    <h2 class="text-base lg:text-lg font-bold text-slate-900 leading-tight">
                        @yield('page-title', 'Dashboard Admin')
                    </h2>
                    <p class="text-xs text-slate-500 hidden sm:block">
                        Kelola sistem ClassSync
                    </p>
                    @if($schoolName)
                        <div class="mt-0.5 flex min-w-0 items-center gap-1.5 text-xs font-medium text-slate-500">
                            @if($schoolLogo)
                                <img src="{{ $schoolLogo }}" alt="" class="h-4 w-4 rounded object-cover">
                            @else
                                <span aria-hidden="true">🏫</span>
                            @endif
                            <span class="max-w-32 truncate">{{ $schoolName }}</span>
                        </div>
                    @endif
                </div>
            </div>

            <!-- ADMIN PROFILE HEADER -->
            <div class="flex items-center gap-3">
                <div class="hidden sm:block text-right">
                    <p class="text-sm font-semibold text-slate-800 leading-tight">
                        {{ Auth::user()->name ?? 'Admin' }}
                    </p>
                    <p class="text-xs text-blue-600 font-medium">
                        {{ strtolower(Auth::user()->role ?? '') === 'superadmin' ? 'Superadmin' : 'Administrator' }}
                    </p>
                </div>

                <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-blue-600 to-indigo-600 flex items-center justify-center text-white font-bold text-base shadow-sm">
                    {{ strtoupper(substr(Auth::user()->name ?? 'A', 0, 1)) }}
                </div>
            </div>

        </header>


        <!-- ================= CONTENT ================= -->
        <main class="p-4 lg:p-8 flex-1">
            @yield('content')
        </main>

    </div>

</div>


<!-- ================================================= -->
<!-- MOBILE SIDEBAR TOGGLE SCRIPT -->
<!-- ================================================= -->
<script>
    function toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        const backdrop = document.getElementById('sidebar-backdrop');

        sidebar.classList.toggle('-translate-x-full');
        sidebar.classList.toggle('sidebar-closed');
        if (backdrop) {
            backdrop.classList.toggle('hidden');
        }
    }
</script>

@stack('scripts')

</body>
</html>
