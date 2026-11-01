@extends('layouts.admin')

@section('title', 'Monitoring Presensi Siswa | ClassSync')
@section('page-title', 'Monitoring Presensi Siswa')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-xl">👥</div>
            <div>
                <h1 class="text-xl font-bold text-slate-900">Monitoring Presensi Siswa</h1>
                <p class="text-xs text-slate-500 mt-0.5">Pantau kehadiran siswa berdasarkan sesi kelas secara real-time dan historis.</p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-3 bg-slate-50 p-2.5 rounded-xl border border-slate-200 text-xs">
            <div class="flex items-center gap-2"><span class="relative flex h-2.5 w-2.5"><span id="live-pulse" class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span><span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-500"></span></span><span id="sync-status" class="font-semibold text-slate-700">Auto-sync Aktif</span></div>
            <div class="h-4 w-px bg-slate-300 hidden sm:block"></div>
            <label for="refresh-interval" class="text-slate-500">Interval:</label>
            <select id="refresh-interval" onchange="changeInterval()" class="bg-white border border-slate-300 rounded-lg px-2 py-1 text-slate-700 font-medium focus:outline-none focus:ring-1 focus:ring-blue-500"><option value="15">15 dtk</option><option value="30" selected>30 dtk</option><option value="60">60 dtk</option><option value="pause">Jeda (Off)</option></select>
            <span id="timer-badge" class="px-2.5 py-1 rounded-lg bg-blue-100 text-blue-700 font-mono font-bold">--s</span>
            <button type="button" id="btn-refresh" onclick="manualRefresh()" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 font-semibold rounded-lg transition disabled:opacity-60 disabled:cursor-not-allowed"><span id="btn-refresh-icon">🔄</span><span>Refresh</span></button>
        </div>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 relative overflow-hidden"><div class="absolute top-0 left-0 w-1.5 h-full bg-slate-400"></div><p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Presensi</p><p id="kpi-total" class="text-3xl font-extrabold text-slate-900 mt-2">0</p><p class="text-xs text-slate-400 mt-1">Data sesuai filter</p></div>
        <div class="bg-white rounded-2xl border border-emerald-100 shadow-sm p-5 relative overflow-hidden"><div class="absolute top-0 left-0 w-1.5 h-full bg-emerald-500"></div><p class="text-xs font-semibold uppercase tracking-wider text-emerald-600">Hadir</p><p id="kpi-hadir" class="text-3xl font-extrabold text-slate-900 mt-2">0</p><p class="text-xs text-slate-400 mt-1">Siswa hadir</p></div>
        <div class="bg-white rounded-2xl border border-orange-100 shadow-sm p-5 relative overflow-hidden"><div class="absolute top-0 left-0 w-1.5 h-full bg-orange-500"></div><p class="text-xs font-semibold uppercase tracking-wider text-orange-600">Terlambat</p><p id="kpi-terlambat" class="text-3xl font-extrabold text-slate-900 mt-2">0</p><p class="text-xs text-slate-400 mt-1">Siswa terlambat</p></div>
        <div class="bg-white rounded-2xl border border-blue-100 shadow-sm p-5 relative overflow-hidden"><div class="absolute top-0 left-0 w-1.5 h-full bg-blue-500"></div><p class="text-xs font-semibold uppercase tracking-wider text-blue-600">Izin</p><p id="kpi-izin" class="text-3xl font-extrabold text-slate-900 mt-2">0</p><p class="text-xs text-slate-400 mt-1">Siswa izin</p></div>
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 relative overflow-hidden"><div class="absolute top-0 left-0 w-1.5 h-full bg-slate-500"></div><p class="text-xs font-semibold uppercase tracking-wider text-slate-600">Sakit</p><p id="kpi-sakit" class="text-3xl font-extrabold text-slate-900 mt-2">0</p><p class="text-xs text-slate-400 mt-1">Siswa sakit</p></div>
        <div class="bg-white rounded-2xl border border-rose-100 shadow-sm p-5 relative overflow-hidden"><div class="absolute top-0 left-0 w-1.5 h-full bg-rose-500"></div><p class="text-xs font-semibold uppercase tracking-wider text-rose-600">Alfa</p><p id="kpi-alfa" class="text-3xl font-extrabold text-slate-900 mt-2">0</p><p class="text-xs text-slate-400 mt-1">Tidak hadir</p></div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-4">
            <div><label for="filter-day" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">Filter Hari / Waktu</label><select id="filter-day" onchange="changeDayFilter()" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2.5 text-sm text-slate-800 font-medium focus:outline-none focus:ring-2 focus:ring-blue-500"><option value="all" selected>Semua Hari</option>@foreach($days as $day)<option value="{{ $day }}">{{ $day }}</option>@endforeach<option value="specific_date">📅 Tanggal Spesifik</option></select><div id="specific-date-wrapper" class="hidden mt-2"><input type="date" id="filter-date" onchange="applyFilters()" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2.5 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500"></div></div>
            <div><label for="filter-class" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">Filter Kelas</label><select id="filter-class" onchange="applyFilters()" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2.5 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500"><option value="all">Semua Kelas</option>@foreach($classes as $class)<option value="{{ $class->id }}">{{ $class->name }}{{ $class->room ? ' ('.$class->room.')' : '' }}</option>@endforeach</select></div>
            <div><label for="filter-jp" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">Filter JP</label><select id="filter-jp" onchange="applyFilters()" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2.5 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500"><option value="all">Semua JP</option>@foreach($jpOptions as $jp)<option value="{{ $jp }}">JP{{ $jp }}</option>@endforeach</select></div>
            <div><label for="filter-status" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">Status Presensi</label><select id="filter-status" onchange="applyFilters()" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2.5 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500"><option value="all">Semua Status</option><option value="hadir">🟢 Hadir</option><option value="terlambat">🟠 Terlambat</option><option value="izin">🔵 Izin</option><option value="sakit">⚪ Sakit</option><option value="alfa">🔴 Alfa</option></select></div>
            <div class="lg:col-span-2"><label for="search-input" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">Cari Siswa / Guru / Mapel</label><div class="relative"><input type="text" id="search-input" oninput="debounceSearch()" placeholder="Nama siswa, NIS, guru, atau mapel..." class="w-full bg-slate-50 border border-slate-300 rounded-xl pl-9 pr-3 py-2.5 text-sm text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500"><span class="absolute left-3 top-3 text-slate-400 text-sm">🔍</span></div></div>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 bg-slate-50/70"><div><h2 class="text-base font-bold text-slate-900 flex items-center gap-2">📋 Tabel Presensi Siswa</h2><p class="text-xs text-slate-500 mt-0.5">Menampilkan presensi individual siswa dari sesi pembelajaran</p></div><div class="text-xs text-slate-500 font-medium flex items-center gap-2"><span id="rows-count-badge" class="px-2 py-0.5 rounded-full bg-slate-200 text-slate-700 font-semibold">0 data</span><span>•</span><span id="last-sync-time">Terakhir sync: --:--:--</span></div></div>
        <div class="overflow-x-auto"><table class="w-full text-sm text-left border-collapse"><thead class="bg-slate-100 text-slate-600 text-xs uppercase font-semibold tracking-wider border-b border-slate-200"><tr><th class="px-5 py-3.5">Tanggal / Hari</th><th class="px-5 py-3.5">Siswa</th><th class="px-5 py-3.5">Kelas</th><th class="px-5 py-3.5">Mata Pelajaran</th><th class="px-5 py-3.5">Guru</th><th class="px-5 py-3.5">Jadwal</th><th class="px-5 py-3.5">Waktu Presensi</th><th class="px-5 py-3.5">Status</th><th class="px-5 py-3.5">Catatan</th></tr></thead><tbody id="monitoring-table-body" class="divide-y divide-slate-100"><tr><td colspan="9" class="px-6 py-12 text-center text-slate-500"><span class="animate-spin text-xl">⏳</span> Memuat data presensi...</td></tr></tbody></table></div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    let refreshSeconds = 30;
    let countdown = 30;
    let countdownId = null;
    let isFetching = false;
    let searchDebounceTimeout = null;
    const dataUrl = "{{ route('admin.absensi.data') }}";

    document.addEventListener('DOMContentLoaded', () => {
        changeDayFilter(false);
        fetchMonitoringData();
        startTimer();

        document.addEventListener('visibilitychange', () => {
            if (document.hidden) {
                pauseTimer();
                setSyncState('Jeda (Tab Tidak Aktif)', false);
            } else {
                setSyncState('Auto-sync Aktif', true);
                if (refreshSeconds !== 'pause') {
                    countdown = 0;
                    fetchMonitoringData();
                    startTimer();
                }
            }
        });
    });
    function startTimer() { clearInterval(countdownId); if (refreshSeconds === 'pause') { document.getElementById('timer-badge').innerText = 'Paused'; return; } countdown = Number(refreshSeconds); updateTimer(); countdownId = setInterval(() => { countdown--; updateTimer(); if (countdown <= 0) { fetchMonitoringData(); countdown = Number(refreshSeconds); } }, 1000); }
    function pauseTimer() { clearInterval(countdownId); }
    function updateTimer() { document.getElementById('timer-badge').innerText = `${countdown}s`; }
    function setSyncState(label, isActive) { document.getElementById('sync-status').innerText = label; document.getElementById('live-pulse').classList.toggle('animate-ping', isActive); }
    function changeInterval() { refreshSeconds = document.getElementById('refresh-interval').value; const paused = refreshSeconds === 'pause'; setSyncState(paused ? 'Sync Dijeda' : 'Auto-sync Aktif', !paused); if (paused) { pauseTimer(); document.getElementById('timer-badge').innerText = 'Paused'; } else startTimer(); }
    function manualRefresh() { if (isFetching) return; const icon = document.getElementById('btn-refresh-icon'); icon.classList.add('animate-spin'); fetchMonitoringData(() => { icon.classList.remove('animate-spin'); if (refreshSeconds !== 'pause') startTimer(); }); }
    function changeDayFilter() { const specific = document.getElementById('filter-day').value === 'specific_date'; const wrapper = document.getElementById('specific-date-wrapper'); const input = document.getElementById('filter-date'); wrapper.classList.toggle('hidden', !specific); if (specific && !input.value) input.value = new Date().toISOString().slice(0, 10); if (!specific) input.value = ''; fetchMonitoringData(); }
    function applyFilters() { fetchMonitoringData(); }
    function debounceSearch() { clearTimeout(searchDebounceTimeout); searchDebounceTimeout = setTimeout(fetchMonitoringData, 350); }
    function fetchMonitoringData(callback) { if (isFetching) return; isFetching = true; const refreshButton = document.getElementById('btn-refresh'); refreshButton.disabled = true; setSyncState('Memperbarui data...', true); const selectedDay = document.getElementById('filter-day').value; const params = new URLSearchParams({ day: selectedDay === 'specific_date' ? 'all' : selectedDay, date: selectedDay === 'specific_date' ? document.getElementById('filter-date').value : '', class_id: document.getElementById('filter-class').value, jp: document.getElementById('filter-jp').value, status: document.getElementById('filter-status').value, search: document.getElementById('search-input').value }); fetch(`${dataUrl}?${params}`, { headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' } }).then(response => { if (!response.ok) throw new Error(`HTTP ${response.status}`); return response.json(); }).then(result => { if (!result.success) throw new Error('Monitoring data tidak berhasil dimuat'); renderKpi(result.kpi); renderTable(result.data); document.getElementById('rows-count-badge').innerText = `${result.total_rows} data`; document.getElementById('last-sync-time').innerText = `Terakhir sync: ${result.timestamp}`; }).catch(error => { console.error('Attendance monitoring fetch error:', error); setSyncState('Gagal memperbarui data', false); }).finally(() => { isFetching = false; refreshButton.disabled = false; if (typeof callback === 'function') callback(); if (refreshSeconds !== 'pause' && !document.hidden) setSyncState('Auto-sync Aktif', true); }); }
    function renderKpi(kpi) { document.getElementById('kpi-total').innerText = kpi.total ?? 0; document.getElementById('kpi-hadir').innerText = kpi.hadir ?? 0; document.getElementById('kpi-terlambat').innerText = kpi.terlambat ?? 0; document.getElementById('kpi-izin').innerText = kpi.izin ?? 0; document.getElementById('kpi-sakit').innerText = kpi.sakit ?? 0; document.getElementById('kpi-alfa').innerText = kpi.alfa ?? 0; }
    function escapeHtml(value) {
        return String(value ?? '')
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#039;');
    }

    function statusClass(status) { return ['hadir', 'present'].includes(status) ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : ['terlambat', 'late'].includes(status) ? 'bg-orange-50 text-orange-700 border-orange-200' : status === 'izin' ? 'bg-blue-50 text-blue-700 border-blue-200' : status === 'sakit' ? 'bg-slate-100 text-slate-600 border-slate-300' : 'bg-rose-50 text-rose-700 border-rose-200'; }
    function renderTable(rows) {
        const body = document.getElementById('monitoring-table-body');
        if (!rows?.length) {
            body.innerHTML = '<tr><td colspan="9" class="px-6 py-12 text-center text-slate-500"><div class="text-3xl mb-2">🔍</div><p class="font-semibold text-slate-700">Tidak ada data presensi yang sesuai filter</p><p class="text-xs text-slate-400 mt-1">Coba ubah tanggal, kelas, status, atau kata kunci.</p></td></tr>';
            return;
        }

        body.innerHTML = rows.map(item => {
            const safeItem = Object.fromEntries(
                Object.entries(item).map(([key, value]) => [key, escapeHtml(value)])
            );

            return `<tr class="hover:bg-slate-50/80 transition"><td class="px-5 py-4 whitespace-nowrap"><p class="font-semibold text-slate-800">${safeItem.day}</p><p class="text-xs text-slate-500">${safeItem.date_formatted}</p></td><td class="px-5 py-4 whitespace-nowrap"><p class="font-semibold text-slate-900">${safeItem.student_name}</p><p class="text-xs text-slate-400">NIS: ${safeItem.student_nis}</p></td><td class="px-5 py-4 whitespace-nowrap"><p class="font-semibold text-slate-800">${safeItem.class_name}</p><p class="text-xs text-slate-400">📍 ${safeItem.class_room}</p></td><td class="px-5 py-4 whitespace-nowrap"><p class="font-medium text-slate-800">${safeItem.subject_name}</p></td><td class="px-5 py-4 whitespace-nowrap text-slate-700">${safeItem.teacher_name}</td><td class="px-5 py-4 whitespace-nowrap font-mono text-xs text-slate-600">${safeItem.schedule_time}</td><td class="px-5 py-4 whitespace-nowrap font-mono text-xs text-slate-700">${safeItem.attendance_time}</td><td class="px-5 py-4 whitespace-nowrap"><span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold border ${statusClass(item.status)}">${safeItem.status_label}</span></td><td class="px-5 py-4 min-w-[180px] text-xs text-slate-500">${safeItem.notes}</td></tr>`;
        }).join('');
    }
</script>
@endpush
