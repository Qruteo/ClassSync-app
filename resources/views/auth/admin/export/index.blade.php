@extends('layouts.admin')

@section('page-title', 'Export Data ClassSync')

@section('content')

<div class="max-w-5xl mx-auto space-y-6">

    {{-- HEADER --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-slate-900 tracking-tight flex items-center gap-2">
                <span>📥</span> Export Data ClassSync
            </h2>
            <p class="text-slate-500 text-sm mt-1">
                Unduh data dari sistem ClassSync dalam format CSV atau Excel (.xlsx).
            </p>
        </div>

        <a href="{{ route('admin.dashboard') }}"
           class="inline-flex items-center gap-2 px-4 py-2 bg-white border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 transition text-sm font-medium shadow-sm">
            ← Kembali ke Dashboard
        </a>
    </div>

    {{-- SUCCESS ALERT --}}
    @if(session('success'))
        <div class="rounded-2xl bg-emerald-50 border border-emerald-200 p-4 text-emerald-700 shadow-sm flex items-center gap-3">
            <span class="text-xl">✅</span>
            <span class="text-sm font-medium">{{ session('success') }}</span>
        </div>
    @endif

    {{-- MAIN FORM --}}
    <form id="export-form" action="{{ route('admin.export.download') }}" method="POST" class="space-y-6">
        @csrf

        {{-- STEP 1: PILIH JENIS DATA --}}
        <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm">
            <h3 class="text-lg font-bold text-slate-900 mb-1 flex items-center gap-2">
                <span class="w-7 h-7 rounded-lg bg-blue-100 text-blue-700 flex items-center justify-center text-sm font-extrabold">1</span>
                <span>Pilih Jenis Data yang Akan Diekspor</span>
            </h3>
            <p class="text-xs text-slate-500 mb-5 ml-9">
                Pilih kategori data yang ingin diunduh dari database ClassSync.
            </p>

            @php
                $types = [
                    'siswa'          => ['label' => 'Data Siswa',        'icon' => '👨‍🎓', 'desc' => 'NIS, Nama, Email, Kelas'],
                    'guru'           => ['label' => 'Data Guru',         'icon' => '👩‍🏫', 'desc' => 'Kode, Nama, Email'],
                    'kelas'          => ['label' => 'Data Kelas',        'icon' => '🏫',  'desc' => 'Nama, Ruangan, QR Token'],
                    'mata-pelajaran' => ['label' => 'Mata Pelajaran',    'icon' => '📚',  'desc' => 'Nama dan kode mata pelajaran'],
                    'schedule'       => ['label' => 'Jadwal Pelajaran',  'icon' => '🗓️', 'desc' => 'Hari, Jam, Kelas, Guru'],
                    'absensi'        => ['label' => 'Rekap Absensi Guru','icon' => '📊',  'desc' => 'Sesi Mengajar & Kehadiran'],
                    'absensi-siswa'  => ['label' => 'Absensi Siswa',     'icon' => '🧑‍🎓',  'desc' => 'Hadir, Terlambat, Sakit, Izin, Alfa'],
                ];
            @endphp

            <div class="grid grid-cols-2 sm:grid-cols-4 md:grid-cols-7 gap-3">
                @foreach($types as $key => $info)
                    <label id="card-{{ $key }}"
                           class="relative flex flex-col p-4 rounded-xl border-2 cursor-pointer transition hover:border-blue-400 group {{ $selectedType === $key ? 'border-blue-600 bg-blue-50/50 shadow-sm' : 'border-slate-200 bg-white' }}">
                        <input type="radio" name="type" value="{{ $key }}" class="sr-only"
                               {{ $selectedType === $key ? 'checked' : '' }}
                               onchange="onTypeChange('{{ $key }}')">

                        <span class="text-3xl mb-2 group-hover:scale-110 transition-transform">{{ $info['icon'] }}</span>
                        <span class="font-bold text-slate-900 text-xs leading-tight mb-1">{{ $info['label'] }}</span>
                        <span class="text-[10px] text-slate-500 leading-normal">{{ $info['desc'] }}</span>

                        {{-- Badge Jumlah Data --}}
                        @if(isset($counts[$key]))
                            <span class="mt-2 inline-block text-[10px] font-bold text-blue-600 bg-blue-50 border border-blue-100 rounded-full px-2 py-0.5 text-center">
                                {{ number_format($counts[$key]) }} data
                            </span>
                        @endif
                    </label>
                @endforeach
            </div>
        </div>

        {{-- STEP 2: FILTER & FORMAT --}}
        <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm space-y-5">
            <h3 class="text-lg font-bold text-slate-900 mb-1 flex items-center gap-2">
                <span class="w-7 h-7 rounded-lg bg-blue-100 text-blue-700 flex items-center justify-center text-sm font-extrabold">2</span>
                <span>Pengaturan & Filter Data</span>
            </h3>

            {{-- Filter: Kelas --}}
            <div id="filter-kelas" class="{{ in_array($selectedType, ['siswa','schedule','absensi','absensi-siswa']) ? 'block' : 'hidden' }} space-y-1.5">
                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wide">Filter Kelas</label>
                <select name="class_id" id="input-class-id"
                        class="w-full max-w-xs bg-white border border-slate-200 rounded-xl px-4 py-2.5 text-sm text-slate-800 focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    <option value="all">Semua Kelas</option>
                    @foreach($classes as $cls)
                        <option value="{{ $cls->id }}">{{ $cls->name }}{{ $cls->room ? ' — '.$cls->room : '' }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Filter: Hari (Jadwal) --}}
            <div id="filter-hari" class="{{ $selectedType === 'schedule' ? 'block' : 'hidden' }} space-y-1.5">
                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wide">Filter Hari</label>
                <select name="day" id="input-day"
                        class="w-full max-w-xs bg-white border border-slate-200 rounded-xl px-4 py-2.5 text-sm text-slate-800 focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    <option value="all">Semua Hari</option>
                    @foreach($days as $d)
                        <option value="{{ $d }}">{{ $d }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Filter: Rentang Tanggal (Absensi Guru & Siswa) --}}
            <div id="filter-tanggal" class="{{ in_array($selectedType, ['absensi','absensi-siswa']) ? 'block' : 'hidden' }}">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 max-w-md">
                    <div class="space-y-1.5">
                        <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wide">Dari Tanggal</label>
                        <input type="date" name="start_date" id="input-start-date"
                               class="w-full bg-white border border-slate-200 rounded-xl px-4 py-2.5 text-sm text-slate-800 focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wide">Sampai Tanggal</label>
                        <input type="date" name="end_date" id="input-end-date"
                               class="w-full bg-white border border-slate-200 rounded-xl px-4 py-2.5 text-sm text-slate-800 focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    </div>
                </div>
            </div>

            {{-- Filter: Status Sesi (Absensi Guru) --}}
            <div id="filter-status-absensi" class="{{ $selectedType === 'absensi' ? 'block' : 'hidden' }} space-y-1.5">
                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wide">Filter Status Sesi</label>
                <select name="status_absensi" id="input-status-absensi"
                        class="w-full max-w-xs bg-white border border-slate-200 rounded-xl px-4 py-2.5 text-sm text-slate-800 focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    <option value="all">Semua Status</option>
                    <option value="completed">✅ Selesai</option>
                    <option value="terlambat">🟠 Terlambat</option>
                    <option value="missed">🔴 Tidak Absen</option>
                </select>
            </div>

            {{-- Filter: Status Sesi (Monitoring) --}}
            <div id="filter-status-monitoring" class="{{ $selectedType === 'monitoring' ? 'block' : 'hidden' }} space-y-1.5">
                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wide">Filter Status Sesi</label>
                <select name="status_monitoring" id="input-status-monitoring"
                        class="w-full max-w-xs bg-white border border-slate-200 rounded-xl px-4 py-2.5 text-sm text-slate-800 focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    <option value="all">Semua Status</option>
                    <option value="ongoing">🟢 Sedang Berjalan</option>
                    <option value="completed">✅ Selesai</option>
                </select>
            </div>

            <div id="filter-status-siswa" class="{{ $selectedType === 'absensi-siswa' ? 'block' : 'hidden' }} space-y-1.5">
                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wide">Filter Status Kehadiran Siswa</label>
                <select name="student_status" id="input-status-siswa"
                        class="w-full max-w-xs bg-white border border-slate-200 rounded-xl px-4 py-2.5 text-sm text-slate-800 focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    <option value="all">Semua Status</option>
                    <option value="hadir">Hadir</option>
                    <option value="terlambat">Terlambat</option>
                    <option value="sakit">Sakit</option>
                    <option value="izin">Izin</option>
                    <option value="alfa">Alfa</option>
                </select>
            </div>

            {{-- Format Export --}}
            <div class="space-y-2 pt-1">
                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wide">Format File Unduhan</label>
                <div class="flex flex-wrap gap-3">
                    <label id="fmt-csv" class="flex items-center gap-3 p-3.5 pr-5 rounded-xl border-2 cursor-pointer transition border-blue-600 bg-blue-50/50 shadow-sm">
                        <input type="radio" name="format" value="csv" class="sr-only" checked onchange="onFormatChange('csv')">
                        <span class="text-2xl">📄</span>
                        <div>
                            <div class="text-sm font-bold text-slate-900">.CSV</div>
                            <div class="text-[11px] text-slate-500">Ringan & kompatibel Excel</div>
                        </div>
                        <span class="ml-1 text-[10px] font-bold text-blue-700 bg-blue-100 border border-blue-200 rounded-full px-2 py-0.5">Rekomendasi</span>
                    </label>

                    <label id="fmt-xlsx" class="flex items-center gap-3 p-3.5 pr-5 rounded-xl border-2 cursor-pointer transition border-slate-200 bg-white">
                        <input type="radio" name="format" value="xlsx" class="sr-only" onchange="onFormatChange('xlsx')">
                        <span class="text-2xl">📊</span>
                        <div>
                            <div class="text-sm font-bold text-slate-900">.XLSX</div>
                            <div class="text-[11px] text-slate-500">Format Excel dengan styling</div>
                        </div>
                    </label>
                </div>
            </div>

            {{-- Keterangan Kolom Data --}}
            <div id="kolom-info" class="mt-3 rounded-xl bg-slate-50 border border-slate-200 p-4">
                <p class="text-xs font-semibold text-slate-600 mb-2 uppercase tracking-wide">Kolom yang akan diekspor:</p>
                <div id="kolom-list" class="flex flex-wrap gap-2">
                    {{-- Diisi oleh JS --}}
                </div>
            </div>
        </div>

        {{-- SUBMIT BUTTON --}}
        <div class="flex items-center justify-end gap-3 pt-2">
            <button type="submit" id="btn-export"
                    class="w-full sm:w-auto px-8 py-3.5 bg-emerald-600 hover:bg-emerald-700 active:scale-95 text-white rounded-xl font-bold shadow-md hover:shadow-lg transition flex items-center justify-center gap-2 text-sm">
                <span>📥</span>
                <span id="btn-export-label">Unduh Data Siswa (.csv)</span>
            </button>
        </div>

    </form>

</div>

@push('scripts')
<script>
    const typeColumns = {
        'siswa':          ['No', 'NIS', 'Nama Siswa', 'Email', 'Kelas', 'Tanggal Dibuat'],
        'guru':           ['No', 'Kode Guru', 'Nama Guru', 'Email', 'Jumlah Jadwal', 'Tanggal Dibuat'],
        'kelas':          ['No', 'Nama Kelas', 'Ruangan', 'Jumlah Siswa', 'Jumlah Jadwal', 'QR Token'],
        'mata-pelajaran': ['No', 'Nama Mata Pelajaran', 'Kode Mata Pelajaran', 'Jumlah Jadwal',],
        'schedule':       ['No', 'Hari', 'Jam Mulai', 'Jam Selesai', 'Kelas', 'Ruangan', 'Mata Pelajaran', 'Guru', 'Kode Guru'],
        'absensi':        ['No', 'Tanggal', 'Hari', 'Jam Mulai (Jadwal)', 'Jam Selesai (Jadwal)', 'Jam Scan Masuk', 'Jam Selesai Aktual', 'Nama Guru', 'Kode Guru', 'Kelas', 'Ruangan', 'Mata Pelajaran', 'Status Sesi', 'Siswa Hadir', 'Total Siswa Absen', 'Materi', 'Catatan'],
        'absensi-siswa':  ['No', 'Tanggal', 'Kelas', 'Ruangan', 'Mata Pelajaran', 'Nama Guru', 'Nama Siswa', 'NIS', 'Status', 'Waktu Presensi', 'Catatan'],
    };

    const typeLabels = {
        'siswa':          'Data Siswa',
        'guru':           'Data Guru',
        'kelas':          'Data Kelas',
        'mata-pelajaran': 'Mata Pelajaran',
        'schedule':       'Jadwal Pelajaran',
        'absensi':        'Rekap Absensi Guru',
        'absensi-siswa':  'Absensi Siswa',
    };

    // Filter visibility rules per type
    const filterRules = {
        'siswa':          { kelas: true,  hari: false, tanggal: false, statusAbsensi: false, statusMonitoring: false },
        'guru':           { kelas: false, hari: false, tanggal: false, statusAbsensi: false, statusMonitoring: false },
        'kelas':          { kelas: false, hari: false, tanggal: false, statusAbsensi: false, statusMonitoring: false },
        'mata-pelajaran': { kelas: false, hari: false, tanggal: false, statusAbsensi: false, statusMonitoring: false },
        'schedule':       { kelas: true,  hari: true,  tanggal: false, statusAbsensi: false, statusMonitoring: false },
        'absensi':        { kelas: true,  hari: false, tanggal: true,  statusAbsensi: true,  statusMonitoring: false },
        'absensi-siswa':  { kelas: true,  hari: false, tanggal: true,  statusAbsensi: false, statusMonitoring: false, statusSiswa: true },
    };

    let currentType = '{{ $selectedType }}';
    let currentFormat = 'csv';

    function toggleEl(id, show) {
        const el = document.getElementById(id);
        if (el) {
            el.classList.toggle('hidden', !show);
        }
    }

    function updateKolomInfo(type) {
        const cols = typeColumns[type] || [];
        const listEl = document.getElementById('kolom-list');
        listEl.innerHTML = cols.map(c =>
            `<span class="inline-block text-[11px] font-medium bg-blue-50 text-blue-700 border border-blue-100 rounded-lg px-2.5 py-1">${c}</span>`
        ).join('');
    }

    function updateButtonLabel() {
        const label = document.getElementById('btn-export-label');
        if (label) {
            const typeName = typeLabels[currentType] || currentType;
            label.textContent = `Unduh ${typeName} (.${currentFormat})`;
        }
    }

    function onTypeChange(typeKey) {
        currentType = typeKey;
        const rules = filterRules[typeKey] || {};

        toggleEl('filter-kelas',              rules.kelas || false);
        toggleEl('filter-hari',               rules.hari || false);
        toggleEl('filter-tanggal',            rules.tanggal || false);
        toggleEl('filter-status-absensi',     rules.statusAbsensi || false);
        toggleEl('filter-status-monitoring',  rules.statusMonitoring || false);
        toggleEl('filter-status-siswa',       rules.statusSiswa || false);

        updateKolomInfo(typeKey);
        updateButtonLabel();

        // Update card visual
        document.querySelectorAll('input[name="type"]').forEach(radio => {
            const card = radio.closest('label');
            if (radio.value === typeKey) {
                card.classList.add('border-blue-600', 'bg-blue-50/50', 'shadow-sm');
                card.classList.remove('border-slate-200', 'bg-white');
            } else {
                card.classList.remove('border-blue-600', 'bg-blue-50/50', 'shadow-sm');
                card.classList.add('border-slate-200', 'bg-white');
            }
        });
    }

    function onFormatChange(fmt) {
        currentFormat = fmt;
        updateButtonLabel();

        // Update format card visual
        ['csv', 'xlsx'].forEach(f => {
            const card = document.getElementById('fmt-' + f);
            if (card) {
                if (f === fmt) {
                    card.classList.add('border-blue-600', 'bg-blue-50/50', 'shadow-sm');
                    card.classList.remove('border-slate-200', 'bg-white');
                } else {
                    card.classList.remove('border-blue-600', 'bg-blue-50/50', 'shadow-sm');
                    card.classList.add('border-slate-200', 'bg-white');
                }
            }
        });
    }

    // Init on page load
    document.addEventListener('DOMContentLoaded', function () {
        onTypeChange(currentType);
        onFormatChange(currentFormat);
    });
</script>
@endpush

@endsection
