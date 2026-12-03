<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @include('partials.pwa-head')

    <title>
        @yield('title', 'ClassSync - Guru')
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

    <!-- MOBILE BACKDROP OVERLAY -->
    <div
        id="sidebar-backdrop"
        onclick="toggleSidebar()"
        class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-40 lg:hidden hidden transition-opacity">
    </div>


    <!-- ================================================= -->
    <!-- SIDEBAR -->
    <!-- ================================================= -->

    <aside
        class="fixed lg:sticky lg:top-0 h-screen z-50
               w-64 bg-white border-r border-slate-200
               transform -translate-x-full lg:translate-x-0
               transition-transform duration-300 flex flex-col justify-between shrink-0"
        id="sidebar">


        <!-- TOP LOGO & BRAND -->
        <div class="shrink-0">
            <div class="h-20 flex items-center justify-between px-5 border-b border-slate-200">
                <button
                    type="button"
                    onclick="toggleSidebar()"
                    aria-label="Tutup sidebar"
                    class="w-9 h-9 rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-700 flex items-center justify-center transition">
                    <span class="text-lg leading-none">&lt;&lt;</span>
                </button>
                <a href="{{ route('teacher.dashboard') }}" class="flex items-center">
                    <img
                        src="{{ asset('images/classsync-logo.png') }}"
                        alt="ClassSync Teacher"
                        class="w-48 h-14 object-contain"
                        onerror="this.onerror=null; this.src=''; this.insertAdjacentHTML('beforebegin', '<div class=\'flex items-center gap-3\'><div class=\'w-9 h-9 rounded-xl bg-blue-600 flex items-center justify-center text-white font-bold text-lg shadow-md\'>C</div><div><span class=\'text-lg font-bold text-slate-900\'>Class<span class=\'text-blue-600\'>Sync</span></span><span class=\'block text-[10px] font-semibold text-blue-600 tracking-wider uppercase\'>Teacher Portal</span></div></div>'); this.remove();"
                    >
                </a>
            </div>
        </div>


        <!-- NAVIGATION LIST (SCROLLABLE IF MANY ITEMS) -->
        <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto">

            <!-- DASHBOARD -->
            <a
                href="{{ route('teacher.dashboard') }}"
                class="sidebar-link {{ request()->routeIs('teacher.dashboard') ? 'active' : '' }} flex items-center gap-3.5 px-4 py-3 rounded-xl text-sm font-semibold">
                <span class="text-xl">🏠</span>
                <span>Dashboard</span>
            </a>

            <!-- SCAN QR -->
            <a
                href="{{ route('teacher.scan') }}"
                class="sidebar-link {{ request()->routeIs('teacher.scan') ? 'active' : '' }} flex items-center gap-3.5 px-4 py-3 rounded-xl text-sm font-semibold">
                <span class="text-xl">📷</span>
                <span>Scan Class QR</span>
            </a>

            <!-- MY SESSIONS -->
            <a
                href="{{ route('teacher.sessions') }}"
                class="sidebar-link {{ request()->routeIs('teacher.sessions', 'teacher.session') ? 'active' : '' }} flex items-center gap-3.5 px-4 py-3 rounded-xl text-sm font-semibold">
                <span class="text-xl">📚</span>
                <span>Sesi Mengajar</span>
            </a>

            <!-- ATTENDANCE -->
            <a
                href="{{ route('teacher.attendance') }}"
                class="sidebar-link {{ request()->routeIs('teacher.attendance') ? 'active' : '' }} flex items-center gap-3.5 px-4 py-3 rounded-xl text-sm font-semibold">
                <span class="text-xl">🕘</span>
                <span>Kehadiran</span>
            </a>

            <!-- SCHEDULE -->
            <a
                href="{{ route('teacher.schedule') }}"
                class="sidebar-link {{ request()->routeIs('teacher.schedule') ? 'active' : '' }} flex items-center gap-3.5 px-4 py-3 rounded-xl text-sm font-semibold">
                <span class="text-xl">📅</span>
                <span>Jadwal</span>
            </a>

            <!-- PROFILE -->
            <a
                href="{{ route('teacher.profile') }}"
                class="sidebar-link {{ request()->routeIs('teacher.profile') ? 'active' : '' }} flex items-center gap-3.5 px-4 py-3 rounded-xl text-sm font-semibold">
                <span class="text-xl">👤</span>
                <span>Profil</span>
            </a>

        </nav>


        <!-- FIXED LOGOUT BUTTON AT BOTTOM LEFT -->
        <div class="p-4 border-t border-slate-200 shrink-0 bg-white">
            @include('partials.pwa-install-button')
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button
                    type="submit"
                    class="w-full flex items-center gap-3.5 px-4 py-3 rounded-xl text-sm font-semibold text-rose-600 hover:bg-rose-50 transition">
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

        <header
            class="h-16 bg-white
                   border-b border-slate-200
                   flex items-center justify-between
                   px-4 sm:px-6 lg:px-8 sticky top-0 z-30 shadow-sm shrink-0">


            <div class="flex items-center gap-4">

                <!-- MOBILE BUTTON -->
                <button
                    onclick="toggleSidebar()"
                    class="w-10 h-10
                           rounded-lg
                           bg-slate-100
                           flex items-center
                           justify-center text-lg font-bold">
                    ☰
                </button>

                <!-- PAGE TITLE -->
                <div class="min-w-0">
                    <span class="block truncate text-sm font-semibold text-slate-700">
                        @yield('page-title', 'Dashboard')
                    </span>
                    @if($schoolName)
                        <div class="flex min-w-0 items-center gap-1.5 text-xs font-medium text-slate-500">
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

            <!-- TEACHER BADGE -->
            <div class="flex items-center gap-3">
                <div class="hidden sm:block text-right">
                    <p class="text-sm font-semibold text-slate-800 leading-tight">
                        {{ Auth::user()->name ?? 'Guru' }}
                    </p>
                    <p class="text-xs text-blue-600 font-medium">
                        Pengajar
                    </p>
                </div>
                <div class="w-10 h-10 rounded-xl bg-blue-600 text-white flex items-center justify-center text-sm font-bold shadow-sm">
                    {{ strtoupper(substr(Auth::user()->name ?? 'G', 0, 1)) }}
                </div>
            </div>

        </header>


        <!-- ================= CONTENT ================= -->

        <main class="p-4 sm:p-6 lg:p-8 flex-1">

            @yield('content')

        </main>

    </div>

</div>


<!-- ================================================= -->
<!-- MOBILE SIDEBAR SCRIPT -->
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