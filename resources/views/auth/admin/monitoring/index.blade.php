@extends('layouts.admin')

@section('title', 'Monitoring Kehadiran Guru | ClassSync')
@section('page-title', 'Monitoring Kehadiran Guru')

@section('content')
<div class="space-y-6">

    <!-- ================= TOP HEADER & SYNC BAR ================= -->
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
        <div>
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-xl font-bold">
                    📡
                </div>
                <div>
                    <h1 class="text-xl font-bold text-slate-900">
                        Monitoring Kehadiran & Aktivitas Guru
                    </h1>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Pemantauan real-time kelas yang sedang berlangsung serta rekap data historis pengajaran.
                    </p>
                </div>
            </div>
        </div>

        <!-- AUTO REFRESH CONTROLS (VPS RESOURCE FRIENDLY) -->
        <div class="flex flex-wrap items-center gap-3 bg-slate-50 p-2.5 rounded-xl border border-slate-200 text-xs">
            <div class="flex items-center gap-2">
                <span class="relative flex h-2.5 w-2.5">
                    <span id="live-pulse" class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                    <span id="live-dot" class="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-500"></span>
                </span>
                <span id="sync-status" class="font-semibold text-slate-700">Auto-sync Aktif</span>
            </div>

            <div class="h-4 w-px bg-slate-300 hidden sm:block"></div>

            <!-- INTERVAL SELECT -->
            <div class="flex items-center gap-1.5">
                <label for="refresh-interval" class="text-slate-500">Interval:</label>
                <select id="refresh-interval" onchange="changeInterval()" class="bg-white border border-slate-300 rounded-lg px-2 py-1 text-slate-700 font-medium focus:outline-none focus:ring-1 focus:ring-blue-500">
                    <option value="15">15 dtk</option>
                    <option value="30" selected>30 dtk</option>
                    <option value="60">60 dtk</option>
                    <option value="pause">Jeda (Off)</option>
                </select>
            </div>

            <!-- COUNTDOWN TIMER BADGE -->
            <span id="timer-badge" class="px-2.5 py-1 rounded-lg bg-blue-100 text-blue-700 font-mono font-bold">
                --s
            </span>

            <!-- MANUAL REFRESH BUTTON -->
            <button
                type="button"
                onclick="manualRefresh()"
                id="btn-refresh"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 font-semibold rounded-lg shadow-xs transition">
                <span id="btn-refresh-icon">🔄</span>
                <span>Refresh</span>
            </button>
        </div>
    </div>


    <!-- ================= KPI CARDS ================= -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
        <!-- ONGOING REALTIME -->
        <div class="bg-white rounded-2xl border border-emerald-100 shadow-sm p-5 relative overflow-hidden">
            <div class="absolute top-0 left-0 w-1.5 h-full bg-emerald-500"></div>
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-emerald-600 flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span> Sedang Mengajar
                    </p>
                    <p id="kpi-ongoing" class="text-3xl font-extrabold text-slate-900 mt-2">
                        0
                    </p>
                    <p class="text-xs text-slate-400 mt-1">Guru di ruang kelas saat ini</p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-2xl">
                    👨‍🏫
                </div>
            </div>
        </div>

        <!-- COMPLETED TODAY -->
        <div class="bg-white rounded-2xl border border-blue-100 shadow-sm p-5 relative overflow-hidden">
            <div class="absolute top-0 left-0 w-1.5 h-full bg-blue-500"></div>
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-blue-600">
                        Selesai Hari Ini
                    </p>
                    <p id="kpi-completed" class="text-3xl font-extrabold text-slate-900 mt-2">
                        0
                    </p>
                    <p class="text-xs text-slate-400 mt-1">Sesi telah disubmit</p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-2xl">
                    ✓
                </div>
            </div>
        </div>

        <!-- LATE TODAY -->
        <div class="bg-white rounded-2xl border border-amber-100 shadow-sm p-5 relative overflow-hidden">
            <div class="absolute top-0 left-0 w-1.5 h-full bg-amber-500"></div>
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-amber-600">
                        Terlambat
                    </p>
                    <p id="kpi-late" class="text-3xl font-extrabold text-slate-900 mt-2">
                        0
                    </p>
                    <p class="text-xs text-slate-400 mt-1">Guru masuk melewati toleransi</p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-2xl">
                    ⚠️
                </div>
            </div>
        </div>

        <!-- MISSED TODAY -->
        <div class="bg-white rounded-2xl border border-rose-100 shadow-sm p-5 relative overflow-hidden">
            <div class="absolute top-0 left-0 w-1.5 h-full bg-rose-500"></div>
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-rose-600">
                        Tidak Absen
                    </p>
                    <p id="kpi-missed" class="text-3xl font-extrabold text-slate-900 mt-2">
                        0
                    </p>
                    <p class="text-xs text-slate-400 mt-1">Guru tidak membuka sesi</p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center text-2xl">
                    🚫
                </div>
            </div>
        </div>

        <!-- TOTAL JADWAL TODAY -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 relative overflow-hidden">
            <div class="absolute top-0 left-0 w-1.5 h-full bg-slate-400"></div>
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                        Total Jadwal Hari Ini
                    </p>
                    <p id="kpi-total-today" class="text-3xl font-extrabold text-slate-900 mt-2">
                        0
                    </p>
                    <p class="text-xs text-slate-400 mt-1">Seluruh sesi terjadwal</p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-slate-50 text-slate-600 flex items-center justify-center text-2xl">
                    📅
                </div>
            </div>
        </div>
    </div>


    <!-- ================= FILTER & SEARCH BAR ================= -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <!-- FILTER HARI -->
            <div>
                <label for="filter-day" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                    Filter Hari / Waktu
                </label>
                <select
                    id="filter-day"
                    onchange="changeDayFilter()"
                    class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2.5 text-sm text-slate-800 font-medium focus:outline-none focus:ring-2 focus:ring-blue-500 transition">
                    <option value="today" selected>⭐ Hari Ini (Real-time)</option>
                    <option value="all">Semua Hari (Histori Lengkap)</option>
                    @foreach($days as $day)
                        <option value="{{ $day }}">{{ $day }}</option>
                    @endforeach
                    <option value="specific_date">📅 Tanggal Spesifik</option>
                </select>
                <div id="specific-date-wrapper" class="hidden mt-2">
                    <label for="filter-date" class="sr-only">Pilih tanggal spesifik</label>
                    <input
                        type="date"
                        id="filter-date"
                        onchange="applyFilters()"
                        class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2.5 text-sm text-slate-800 font-medium focus:outline-none focus:ring-2 focus:ring-blue-500 transition"
                    />
                </div>
            </div>

            <!-- FILTER KELAS -->
            <div>
                <label for="filter-class" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                    Filter Kelas
                </label>
                <select
                    id="filter-class"
                    onchange="applyFilters()"
                    class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2.5 text-sm text-slate-800 font-medium focus:outline-none focus:ring-2 focus:ring-blue-500 transition">
                    <option value="all" selected>Semua Kelas</option>
                    @foreach($classes as $c)
                        <option value="{{ $c->id }}">{{ $c->name }} ({{ $c->room ?? 'Ruang Kelas' }})</option>
                    @endforeach
                </select>
            </div>

            <!-- FILTER STATUS -->
            <div>
                <label for="filter-status" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                    Status Kehadiran
                </label>
                <select
                    id="filter-status"
                    onchange="applyFilters()"
                    class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2.5 text-sm text-slate-800 font-medium focus:outline-none focus:ring-2 focus:ring-blue-500 transition">
                    <option value="all" selected>Semua Status</option>
                    <option value="ongoing">🟢 Sedang Mengajar</option>
                    <option value="completed">🔵 Sudah Selesai</option>
                    <option value="late">🟡 Sudah Selesai • Terlambat</option>
                    <option value="missed_pending">🔴 Tidak Absen Sama Sekali / Belum Absen</option>
                </select>
            </div>

            <!-- SEARCH GURU / MAPEL -->
            <div>
                <label for="search-input" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                    Cari Guru / Mapel
                </label>
                <div class="relative">
                    <input
                        type="text"
                        id="search-input"
                        oninput="debounceSearch()"
                        placeholder="Ketik nama guru / mapel..."
                        class="w-full bg-slate-50 border border-slate-300 rounded-xl pl-9 pr-3 py-2.5 text-sm text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 transition"
                    />
                    <span class="absolute left-3 top-3 text-slate-400 text-sm">🔍</span>
                </div>
            </div>
        </div>
    </div>


    <!-- ================= UNIFIED REAL-TIME & HISTORICAL TABLE ================= -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 bg-slate-50/70">
            <div>
                <h2 class="text-base font-bold text-slate-900 flex items-center gap-2">
                    <span>📋</span> Tabel Presensi & Monitoring Mengajar Guru
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Menampilkan gabungan data sesi real-time dan histori pengajaran
                </p>
            </div>

            <div class="text-xs text-slate-500 font-medium flex items-center gap-2">
                <span id="rows-count-badge" class="px-2 py-0.5 rounded-full bg-slate-200 text-slate-700 font-semibold">0 data</span>
                <span>•</span>
                <span id="last-sync-time">Terakhir sync: --:--:--</span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left border-collapse">
                <thead class="bg-slate-100 text-slate-600 text-xs uppercase font-semibold tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="px-5 py-3.5">Status & Tipe</th>
                        <th class="px-5 py-3.5">Tanggal / Hari</th>
                        <th class="px-5 py-3.5">Guru</th>
                        <th class="px-5 py-3.5">Kelas & Ruang</th>
                        <th class="px-5 py-3.5">Mata Pelajaran</th>
                        <th class="px-5 py-3.5">Jadwal</th>
                        <th class="px-5 py-3.5">Waktu Masuk</th>
                        <th class="px-5 py-3.5">Waktu Submit</th>
                        <th class="px-5 py-3.5">Presensi Siswa</th>
                        <th class="px-5 py-3.5 text-center">Aksi</th>
                    </tr>
                </thead>

                <tbody id="monitoring-table-body" class="divide-y divide-slate-100">
                    <!-- SKELETON / LOADING ROW -->
                    <tr>
                        <td colspan="10" class="px-6 py-12 text-center text-slate-500">
                            <div class="inline-flex items-center gap-3">
                                <span class="animate-spin text-xl">⏳</span>
                                <span class="font-medium">Memuat data monitoring...</span>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div id="monitoring-pagination" class="hidden px-6 py-4 border-t border-slate-200 bg-slate-50/70 flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <p id="pagination-info" class="text-xs text-slate-500"></p>
            <div class="flex items-center gap-2">
                <button id="previous-page-button" type="button" onclick="goToPage(currentPage - 1)" class="px-3 py-2 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-100 disabled:opacity-50 disabled:cursor-not-allowed">
                    Sebelumnya
                </button>
                <span id="pagination-page" class="text-xs font-semibold text-slate-600"></span>
                <button id="next-page-button" type="button" onclick="goToPage(currentPage + 1)" class="px-3 py-2 rounded-lg border border-blue-200 bg-blue-50 text-xs font-semibold text-blue-700 hover:bg-blue-100 disabled:opacity-50 disabled:cursor-not-allowed">
                    Berikutnya
                </button>
            </div>
        </div>
    </div>

</div>


<!-- ================= DETAIL MODAL ================= -->
<div id="detail-modal" class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-sm hidden items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-lg w-full shadow-xl border border-slate-200 overflow-hidden transform transition-all">
        <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between bg-slate-50">
            <h3 class="font-bold text-slate-800 text-base flex items-center gap-2">
                <span>📚</span> Detail Sesi Pembelajaran
            </h3>
            <button onclick="closeModal()" class="w-8 h-8 rounded-lg hover:bg-slate-200 text-slate-500 flex items-center justify-center font-bold text-lg">
                ✕
            </button>
        </div>

        <div class="p-6 space-y-4 text-sm" id="modal-body-content">
            <!-- Injected via JS -->
        </div>

        <div class="px-6 py-3.5 border-t border-slate-100 bg-slate-50 flex justify-end">
            <button onclick="closeModal()" class="px-4 py-2 bg-slate-200 hover:bg-slate-300 text-slate-700 font-semibold rounded-xl text-xs transition">
                Tutup
            </button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // State management
    let refreshSeconds = 30;
    let countdown = 30;
    let intervalId = null;
    let countdownId = null;
    let isFetching = false;
    let currentData = [];
    let searchDebounceTimeout = null;
    let currentPage = 1;
    let lastPage = 1;
    let fetchQueued = false;

    const dataUrl = "{{ route('admin.monitoring.data') }}";

    // Initialize on page load
    document.addEventListener('DOMContentLoaded', function() {
        changeDayFilter(false);
        fetchMonitoringData();
        startTimer();

        // VPS OPTIMIZATION: Pause auto-refresh when tab is inactive to avoid memory/swap thrashing!
        document.addEventListener('visibilitychange', function() {
            if (document.hidden) {
                pauseTimer();
                document.getElementById('sync-status').innerText = 'Jeda (Tab Tidak Aktif)';
                document.getElementById('live-pulse').classList.remove('animate-ping');
            } else {
                document.getElementById('sync-status').innerText = 'Auto-sync Aktif';
                document.getElementById('live-pulse').classList.add('animate-ping');
                if (refreshSeconds !== 'pause') {
                    countdown = 0;
                    fetchMonitoringData();
                    startTimer();
                }
            }
        });
    });

    // Start countdown timer
    function startTimer() {
        clearInterval(countdownId);
        if (refreshSeconds === 'pause') {
            document.getElementById('timer-badge').innerText = 'Paused';
            return;
        }

        countdown = parseInt(refreshSeconds, 10);
        updateTimerDisplay();

        countdownId = setInterval(function() {
            countdown--;
            updateTimerDisplay();
            if (countdown <= 0) {
                fetchMonitoringData();
                countdown = parseInt(refreshSeconds, 10);
            }
        }, 1000);
    }

    function pauseTimer() {
        clearInterval(countdownId);
    }

    function updateTimerDisplay() {
        const badge = document.getElementById('timer-badge');
        if (badge) {
            badge.innerText = countdown + 's';
        }
    }

    function changeInterval() {
        const select = document.getElementById('refresh-interval');
        refreshSeconds = select.value;
        if (refreshSeconds === 'pause') {
            pauseTimer();
            document.getElementById('timer-badge').innerText = 'Paused';
            document.getElementById('sync-status').innerText = 'Sync Dijeda';
            document.getElementById('live-pulse').classList.remove('animate-ping');
        } else {
            document.getElementById('sync-status').innerText = 'Auto-sync Aktif';
            document.getElementById('live-pulse').classList.add('animate-ping');
            startTimer();
        }
    }

    function manualRefresh() {
        const btnIcon = document.getElementById('btn-refresh-icon');
        btnIcon.classList.add('animate-spin');
        fetchMonitoringData(function() {
            btnIcon.classList.remove('animate-spin');
            if (refreshSeconds !== 'pause') {
                countdown = parseInt(refreshSeconds, 10);
            }
        });
    }

    function debounceSearch() {
        clearTimeout(searchDebounceTimeout);
        searchDebounceTimeout = setTimeout(function() {
            currentPage = 1;
            fetchMonitoringData();
        }, 350);
    }

    function changeDayFilter(shouldFetch = true) {
        currentPage = 1;
        const daySelect = document.getElementById('filter-day');
        const dateWrapper = document.getElementById('specific-date-wrapper');
        const dateInput = document.getElementById('filter-date');
        const isSpecificDate = daySelect.value === 'specific_date';

        dateWrapper.classList.toggle('hidden', !isSpecificDate);
        dateInput.toggleAttribute('required', isSpecificDate);

        if (isSpecificDate && !dateInput.value) {
            const today = new Date();
            const month = String(today.getMonth() + 1).padStart(2, '0');
            const day = String(today.getDate()).padStart(2, '0');
            dateInput.value = `${today.getFullYear()}-${month}-${day}`;
        } else if (!isSpecificDate) {
            dateInput.value = '';
        }

        if (shouldFetch) {
            fetchMonitoringData();
        }
    }

    function applyFilters() {
        currentPage = 1;
        fetchMonitoringData();
    }

    // Fetch lightweight JSON data (low memory overhead for 1GB VPS)
    function fetchMonitoringData(callback) {
        if (isFetching) {
            fetchQueued = true;
            return;
        }
        isFetching = true;

        const selectedDay = document.getElementById('filter-day').value;
        const date = selectedDay === 'specific_date'
            ? document.getElementById('filter-date').value
            : '';
        const day = selectedDay === 'specific_date' ? 'all' : selectedDay;
        const classId = document.getElementById('filter-class').value;
        const status = document.getElementById('filter-status').value;
        const search = document.getElementById('search-input').value;

        const params = new URLSearchParams({
            day: day,
            date: date,
            class_id: classId,
            status: status,
            search: search,
            page: currentPage
        });

        fetch(`${dataUrl}?${params.toString()}`, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }
            return response.json();
        })
        .then(res => {
            if (!res.success) {
                throw new Error('Monitoring data tidak berhasil dimuat');
            }

            currentData = res.data;
            currentPage = res.current_page ?? 1;
            lastPage = res.last_page ?? 1;
            renderKPIs(res.kpi);
            renderTable(res.data);
            document.getElementById('rows-count-badge').innerText = `${res.total_rows} data`;
            document.getElementById('last-sync-time').innerText = `Terakhir sync: ${res.timestamp}`;
            renderPagination(res);
        })
        .catch(err => {
            console.error('Monitoring fetch error:', err);
            document.getElementById('sync-status').innerText = 'Gagal memuat data monitoring';
        })
        .finally(() => {
            isFetching = false;
            if (typeof callback === 'function') {
                callback();
            }
            if (fetchQueued) {
                fetchQueued = false;
                fetchMonitoringData();
            }
        });
    }

    function goToPage(page) {
        if (page < 1 || page > lastPage || page === currentPage) return;
        currentPage = page;
        fetchMonitoringData();
    }

    function renderPagination(pagination) {
        const container = document.getElementById('monitoring-pagination');
        const info = document.getElementById('pagination-info');
        const pageLabel = document.getElementById('pagination-page');
        const previousButton = document.getElementById('previous-page-button');
        const nextButton = document.getElementById('next-page-button');
        const totalRows = pagination.total_rows ?? 0;
        const perPage = pagination.per_page ?? 100;
        const firstRow = totalRows === 0 ? 0 : ((pagination.current_page - 1) * perPage) + 1;
        const lastRow = Math.min(pagination.current_page * perPage, totalRows);

        container.classList.toggle('hidden', pagination.last_page <= 1);
        container.classList.toggle('flex', pagination.last_page > 1);
        info.innerText = totalRows > 0
            ? `Menampilkan ${firstRow}-${lastRow} dari ${totalRows} data`
            : 'Tidak ada data';
        pageLabel.innerText = `Halaman ${pagination.current_page} / ${pagination.last_page}`;
        previousButton.disabled = !pagination.has_previous_page;
        nextButton.disabled = !pagination.has_next_page;
    }

    function renderKPIs(kpi) {
        if (!kpi) return;
        document.getElementById('kpi-ongoing').innerText = kpi.ongoing ?? 0;
        document.getElementById('kpi-completed').innerText = kpi.completed_today ?? 0;
        document.getElementById('kpi-late').innerText = kpi.late ?? 0;
        document.getElementById('kpi-missed').innerText = kpi.missed ?? 0;
        document.getElementById('kpi-total-today').innerText = kpi.total_today ?? 0;
    }

    function escapeHtml(value) {
        return String(value ?? '')
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#039;');
    }

    function renderTable(rows) {
        const tbody = document.getElementById('monitoring-table-body');
        if (!rows || rows.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="10" class="px-6 py-12 text-center text-slate-500">
                        <div class="text-3xl mb-2">🔍</div>
                        <p class="font-semibold text-slate-700">Tidak ada data kehadiran yang sesuai filter</p>
                        <p class="text-xs text-slate-400 mt-1">Coba sesuaikan pilihan filter hari, kelas, atau kata kunci pencarian.</p>
                    </td>
                </tr>
            `;
            return;
        }

        let html = '';
        rows.forEach(item => {
            const safeItem = Object.fromEntries(
                Object.entries(item).map(([key, value]) => [key, escapeHtml(value)])
            );

            const isLiveBadge = item.is_live
                ? `<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold border ${safeItem.status_badge_class}">
                     <span class="w-2 h-2 rounded-full bg-emerald-500 animate-ping"></span>
                     ${safeItem.status_label}
                   </span>`
                : `<span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold border ${safeItem.status_badge_class}">
                     ${safeItem.status_label}
                   </span>`;

            const typePill = item.type === 'realtime'
                ? `<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-blue-100 text-blue-800 uppercase tracking-wider">Real-time</span>`
                : `<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-600 uppercase tracking-wider">Histori</span>`;

            const actualStartBadge = item.actual_start !== '-'
                ? (item.is_late 
                    ? `<span class="text-amber-600 font-semibold font-mono">${safeItem.actual_start} (Telat)</span>`
                    : `<span class="text-slate-800 font-mono font-medium">${safeItem.actual_start}</span>`)
                : `<span class="text-slate-400">-</span>`;

            html += `
                <tr class="hover:bg-slate-50/80 transition">
                    <!-- STATUS & TYPE -->
                    <td class="px-5 py-4 whitespace-nowrap">
                        <div class="flex flex-col gap-1 items-start">
                            ${isLiveBadge}
                            ${typePill}
                        </div>
                    </td>

                    <!-- TANGGAL & HARI -->
                    <td class="px-5 py-4 whitespace-nowrap">
                        <p class="font-semibold text-slate-800">${safeItem.day}</p>
                        <p class="text-xs text-slate-500">${safeItem.date_formatted}</p>
                    </td>

                    <!-- GURU -->
                    <td class="px-5 py-4 whitespace-nowrap">
                        <p class="font-semibold text-slate-900">${safeItem.teacher_name}</p>
                        <p class="text-xs text-slate-400">Kode: ${safeItem.teacher_code}</p>
                    </td>

                    <!-- KELAS & RUANG -->
                    <td class="px-5 py-4 whitespace-nowrap">
                        <span class="inline-flex items-center gap-1 font-semibold text-slate-800">
                            🏫 ${safeItem.class_name}
                        </span>
                        <p class="text-xs text-slate-400">📍 ${safeItem.class_room}</p>
                    </td>

                    <!-- MAPEL -->
                    <td class="px-5 py-4 whitespace-nowrap">
                        <p class="font-medium text-slate-800">${safeItem.subject_name}</p>
                    </td>

                    <!-- JADWAL -->
                    <td class="px-5 py-4 whitespace-nowrap font-mono text-xs text-slate-600">
                        ${safeItem.schedule_time}
                    </td>

                    <!-- WAKTU MASUK -->
                    <td class="px-5 py-4 whitespace-nowrap text-xs">
                        ${actualStartBadge}
                    </td>

                    <!-- WAKTU SUBMIT -->
                    <td class="px-5 py-4 whitespace-nowrap text-xs">
                        <p class="font-mono text-slate-700">${safeItem.actual_end}</p>
                        ${item.duration_text !== '-' ? `<p class="text-[11px] text-slate-400 mt-0.5">⏱️ ${safeItem.duration_text}</p>` : ''}
                    </td>

                    <!-- PRESENSI SISWA -->
                    <td class="px-5 py-4 whitespace-nowrap text-xs">
                        <span class="inline-flex items-center gap-1 text-slate-700">
                            👥 ${safeItem.student_attendance}
                        </span>
                    </td>

                    <!-- AKSI -->
                    <td class="px-5 py-4 whitespace-nowrap text-center">
                        <button
                            type="button"
                            onclick="openDetail('${safeItem.id}')"
                            class="px-3 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-600 font-semibold text-xs transition">
                            👁️ Detail
                        </button>
                    </td>
                </tr>
            `;
        });

        tbody.innerHTML = html;
    }

    function openDetail(rowId) {
        const item = currentData.find(d => d.id === rowId);
        if (!item) return;

        const safeItem = Object.fromEntries(
            Object.entries(item).map(([key, value]) => [key, escapeHtml(value)])
        );

        const body = document.getElementById('modal-body-content');
        body.innerHTML = `
            <div class="space-y-3">
                <div class="flex items-center justify-between p-3 rounded-xl bg-slate-50 border border-slate-200">
                    <div>
                        <p class="text-xs text-slate-500">Guru</p>
                        <p class="font-bold text-slate-900">${safeItem.teacher_name} (${safeItem.teacher_code})</p>
                    </div>
                    <div class="text-right">
                        <p class="text-xs text-slate-500">Kelas / Ruang</p>
                        <p class="font-bold text-slate-900">${safeItem.class_name} / ${safeItem.class_room}</p>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3 text-xs">
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                        <p class="text-slate-500">Mata Pelajaran</p>
                        <p class="font-semibold text-slate-800 text-sm mt-0.5">${safeItem.subject_name}</p>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                        <p class="text-slate-500">Waktu Pelaksanaan</p>
                        <p class="font-semibold text-slate-800 text-sm mt-0.5">${safeItem.day}, ${safeItem.date_formatted}</p>
                    </div>
                </div>

                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                    <p class="text-slate-500">Jadwal vs Aktual</p>
                    <p class="font-semibold text-slate-800 mt-1">
                        Jadwal: ${safeItem.schedule_time} | Masuk: ${safeItem.actual_start} | Submit: ${safeItem.actual_end}
                    </p>
                </div>

                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                    <p class="text-slate-500">Status Presensi Siswa</p>
                    <p class="font-semibold text-slate-800 mt-1">${safeItem.student_attendance}</p>
                </div>

                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                    <p class="text-slate-500">Materi yang Diajarkan</p>
                    <p class="text-slate-800 mt-1 font-medium whitespace-pre-line">${item.material !== '-' ? safeItem.material : 'Belum diisi / sesi belum selesai'}</p>
                </div>

                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                    <p class="text-slate-500">Catatan Guru</p>
                    <p class="text-slate-700 mt-1 whitespace-pre-line">${item.notes !== '-' ? safeItem.notes : 'Tidak ada catatan'}</p>
                </div>
            </div>
        `;

        const modal = document.getElementById('detail-modal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeModal() {
        const modal = document.getElementById('detail-modal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
</script>
@endpush
