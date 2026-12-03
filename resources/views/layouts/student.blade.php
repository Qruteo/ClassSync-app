<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @include('partials.pwa-head')
    <title>@yield('title', 'Student Dashboard | ClassSync')</title>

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
        .nav-link {
            transition: all 0.2s ease;
        }
        .nav-link:hover {
            background-color: #f1f5f9;
        }
        .nav-link.active {
            background: linear-gradient(135deg, #2563eb, #315bea);
            color: white;
            box-shadow: 0 4px 10px rgba(37, 99, 235, 0.18);
        }
        .nav-link.active span {
            color: white;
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

    {{-- ===================== SIDEBAR ===================== --}}
    <aside id="sidebar"
           class="fixed lg:sticky lg:top-0 h-screen z-50
                  w-64 bg-white border-r border-slate-200
                  transform -translate-x-full lg:translate-x-0
                  transition-transform duration-300
                  flex flex-col justify-between shrink-0">

        <div class="flex-1 flex flex-col min-h-0">
            {{-- LOGO --}}
            <div class="h-20 flex items-center justify-between px-5 border-b border-slate-200 shrink-0">
                <button
                    type="button"
                    onclick="toggleSidebar()"
                    aria-label="Tutup sidebar"
                    class="w-9 h-9 rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-700 flex items-center justify-center transition">
                    <span class="text-lg leading-none">&lt;&lt;</span>
                </button>
                <a href="{{ route('student.dashboard') }}" class="flex items-center">
                    <img
                        src="{{ asset('images/classsync-logo.png') }}"
                        alt="ClassSync Student"
                        class="w-48 h-14 object-contain"
                        onerror="this.onerror=null; this.src=''; this.insertAdjacentHTML('beforebegin', '<div class=\'flex items-center gap-3\'><div class=\'w-9 h-9 rounded-xl bg-blue-600 flex items-center justify-center text-white font-bold text-lg shadow-md\'>CS</div><div><span class=\'text-lg font-bold text-slate-900\'>Class<span class=\'text-blue-600\'>Sync</span></span><span class=\'block text-[10px] font-semibold text-blue-600 tracking-wider uppercase\'>Student Portal</span></div></div>'); this.remove();"
                    >
                </a>
            </div>

            {{-- USER BRIEF --}}
            <div class="p-4 shrink-0">
                <div class="flex items-center gap-3 bg-slate-50 border border-slate-100 rounded-xl p-3">
                    <div class="w-9 h-9 rounded-full bg-blue-600 text-white flex items-center justify-center font-bold text-sm shrink-0">
                        {{ strtoupper(substr(Auth::user()->name ?? 'S', 0, 1)) }}
                    </div>
                    <div class="min-w-0">
                        <p class="text-sm font-bold text-slate-900 truncate leading-tight">{{ Auth::user()->name }}</p>
                        <p class="text-xs text-slate-400 font-medium mt-0.5">Siswa</p>
                    </div>
                </div>
            </div>

            {{-- NAV --}}
            <nav class="flex-1 px-3 space-y-1 overflow-y-auto pb-4">
                <a href="{{ route('student.dashboard') }}"
                   class="nav-link {{ request()->routeIs('student.dashboard') ? 'active' : 'text-slate-600' }}
                          flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-semibold">
                    <span class="text-lg">📊</span>
                    <span>Dashboard</span>
                </a>
                <a href="{{ route('profile.edit') }}"
                   class="nav-link {{ request()->routeIs('profile.edit') ? 'active' : 'text-slate-600' }}
                          flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-semibold">
                    <span class="text-lg">👤</span>
                    <span>Profil Saya</span>
                </a>
            </nav>
        </div>

        {{-- LOGOUT FIXED AT BOTTOM LEFT --}}
        <div class="p-4 border-t border-slate-100 shrink-0 bg-white">
            @include('partials.pwa-install-button')
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                        class="w-full flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-semibold text-rose-600 hover:bg-rose-50 transition">
                    <span class="text-lg">🚪</span>
                    <span>Keluar</span>
                </button>
            </form>
        </div>

    </aside>


    {{-- ===================== MAIN CONTENT ===================== --}}
    <div class="flex-1 flex flex-col min-w-0">

        {{-- TOPBAR --}}
        <header class="h-16 bg-white border-b border-slate-200 flex items-center justify-between gap-3 px-4 sm:px-6 sticky top-0 z-30 shrink-0">
            <div class="flex items-center gap-3">
                <button onclick="toggleSidebar()"
                        aria-label="Buka atau tutup menu"
                        class="p-2 rounded-lg bg-slate-100 text-slate-600 hover:bg-slate-200 transition">
                    ☰
                </button>
                <div class="min-w-0">
                    <span class="block truncate text-sm font-semibold text-slate-500">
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
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                Siswa Aktif
            </span>
        </header>

        {{-- CONTENT --}}
        <main class="flex-1 p-4 sm:p-6 lg:p-8">
            @yield('content')
        </main>

    </div>

</div>

{{-- MOBILE OVERLAY --}}
<div id="sidebar-overlay"
     class="fixed inset-0 bg-black/30 z-40 hidden lg:hidden"
     onclick="toggleSidebar()">
</div>

<script>
    function toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebar-overlay');
        sidebar.classList.toggle('-translate-x-full');
        sidebar.classList.toggle('sidebar-closed');
        if (overlay) {
            overlay.classList.toggle('hidden');
        }
    }
</script>

@stack('scripts')

</body>
</html>
