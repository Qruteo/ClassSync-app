@extends('layouts.admin')

@section('page-title', 'Import Data Excel')

@section('content')

<div class="max-w-5xl mx-auto space-y-6">

    {{-- HEADER --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-slate-900 tracking-tight flex items-center gap-2">
                <span>📤</span> Import Data Excel
            </h2>
            <p class="text-slate-500 text-sm mt-1">
                Unggah file spreadsheet (.xlsx, .xls, .csv) untuk mengimpor data ke sistem ClassSync.
            </p>
        </div>

        <a href="{{ route('admin.dashboard') }}"
           class="inline-flex items-center gap-2 px-4 py-2 bg-white border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 transition text-sm font-medium shadow-sm">
            ← Kembali ke Dashboard
        </a>
    </div>

    {{-- ERROR ALERT --}}
    @if($errors->any())
        <div class="rounded-2xl bg-red-50 border border-red-200 p-5 text-red-700 shadow-sm">
            <div class="flex items-center gap-3 font-semibold text-base mb-2">
                <span>⚠️</span> Terjadi Kesalahan:
            </div>
            <ul class="list-disc ml-6 space-y-1 text-sm">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- MAIN FORM --}}
    <form action="{{ route('admin.import.parse') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
        @csrf

        {{-- STEP 1: PILIH JENIS DATA --}}
        <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm">
            <h3 class="text-lg font-bold text-slate-900 mb-1 flex items-center gap-2">
                <span class="w-7 h-7 rounded-lg bg-blue-100 text-blue-700 flex items-center justify-center text-sm font-extrabold">1</span>
                <span>Pilih Jenis Data yang Akan Di-upload</span>
            </h3>
            <p class="text-xs text-slate-500 mb-5 ml-9">
                Pilih kategori data yang ingin dimasukkan ke database.
            </p>

            <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
                @php
                    $types = [
                        'siswa' => ['label' => 'Data Siswa', 'icon' => '👨‍🎓', 'desc' => 'Nama, Email, NIS, Kelas'],
                        'guru' => ['label' => 'Data Guru', 'icon' => '👩‍🏫', 'desc' => 'Nama, Email, Kode Guru, Subject ID dari tabel Mata Pelajaran'],
                        'kelas' => ['label' => 'Data Kelas', 'icon' => '🏫', 'desc' => 'Nama Kelas, Ruangan'],
                        'mata-pelajaran' => ['label' => 'Mata Pelajaran', 'icon' => '📚', 'desc' => 'Nama Mata Pelajaran'],
                        'schedule' => ['label' => 'Schedule Matrix', 'icon' => '🗓️', 'desc' => 'Jadwal 10 JP per Kelas'],
                    ];
                @endphp

                @foreach($types as $key => $info)
                    <label class="relative flex flex-col p-4 rounded-xl border-2 cursor-pointer transition hover:border-blue-400 group {{ $selectedType === $key ? 'border-blue-600 bg-blue-50/50 shadow-sm' : 'border-slate-200 bg-white' }}">
                        <input type="radio" name="type" value="{{ $key }}" class="sr-only" {{ $selectedType === $key ? 'checked' : '' }} onchange="onTypeChange('{{ $key }}')">
                        <span class="text-3xl mb-2 group-hover:scale-110 transition-transform">{{ $info['icon'] }}</span>
                        <span class="font-bold text-slate-900 text-sm leading-tight mb-1">{{ $info['label'] }}</span>
                        <span class="text-[11px] text-slate-500 leading-normal">{{ $info['desc'] }}</span>
                    </label>
                @endforeach
            </div>
        </div>

        {{-- OPSI KHUSUS SCHEDULE (Waktu & Hari) --}}
        <div id="schedule-options" class="bg-gradient-to-r from-indigo-900 to-slate-900 rounded-2xl p-6 text-white shadow-md {{ $selectedType === 'schedule' ? 'block' : 'hidden' }}">
            <div class="flex items-center gap-2 mb-4">
                <span class="text-2xl">⚙️</span>
                <div>
                    <h4 class="font-bold text-base">Pengaturan Jam Pelajaran & Hari (Schedule Time)</h4>
                    <p class="text-xs text-indigo-200">Tentukan hari dan durasi jam pelajaran untuk jadwal matrix ini.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                {{-- PILIHAN HARI --}}
                <div>
                    <label class="block text-xs font-semibold text-indigo-200 mb-1.5">PILIH HARI JADWAL</label>
                    <select name="day" class="w-full bg-slate-800 border border-slate-700 rounded-xl px-4 py-2.5 text-sm text-white focus:ring-2 focus:ring-blue-500 focus:outline-none">
                        @foreach(['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'] as $day)
                            <option value="{{ $day }}">{{ $day }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- MODE JP --}}
                <div>
                    <label class="block text-xs font-semibold text-indigo-200 mb-1.5">MODE WAKTU JP (JAM PELAJARAN)</label>
                    <select name="mode" class="w-full bg-slate-800 border border-slate-700 rounded-xl px-4 py-2.5 text-sm text-white focus:ring-2 focus:ring-blue-500 focus:outline-none">
                        <option value="biasa_40">Pelajaran Biasa (40 Menit / JP)</option>
                        <option value="insidentil_30">Insidentil (30 Menit / JP)</option>
                    </select>
                </div>

                {{-- JAM MULAI --}}
                <div>
                    <label class="block text-xs font-semibold text-indigo-200 mb-1.5">JAM MULAI JP 1</label>
                    <input type="time" name="start_time" value="07:00" class="w-full bg-slate-800 border border-slate-700 rounded-xl px-4 py-2.5 text-sm text-white focus:ring-2 focus:ring-blue-500 focus:outline-none">
                </div>
            </div>
        </div>

        {{-- STEP 2: UPLOAD FILE & SAMPLE TEMPLATE --}}
        <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h3 class="text-lg font-bold text-slate-900 mb-1 flex items-center gap-2">
                        <span class="w-7 h-7 rounded-lg bg-blue-100 text-blue-700 flex items-center justify-center text-sm font-extrabold">2</span>
                        <span>Upload File Spreadsheet</span>
                    </h3>
                    <p class="text-xs text-slate-500 ml-9">
                        File dapat berupa format .xlsx, .xls, atau .csv (maksimal 5MB).
                    </p>
                </div>

                {{-- DOWNLOAD SAMPLE TEMPLATE --}}
                <div class="shrink-0 ml-9 sm:ml-0">
                    <a id="download-template-btn"
                       href="{{ route('admin.import.template', $selectedType) }}"
                       class="inline-flex items-center gap-2 px-3.5 py-2 bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-xl hover:bg-emerald-100 transition text-xs font-bold shadow-sm">
                        <span>📥</span> Download Template Excel (.csv)
                    </a>
                </div>
            </div>

            {{-- DRAG & DROP ZONE --}}
            <div class="relative border-2 border-dashed border-slate-300 rounded-2xl p-8 text-center hover:border-blue-500 hover:bg-blue-50/30 transition group">
                <input type="file" name="file" id="file-input" required accept=".xlsx,.xls,.csv" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer" onchange="onFileSelected(this)">

                <div class="space-y-3 pointer-events-none">
                    <div class="w-16 h-16 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center text-3xl mx-auto group-hover:scale-110 transition-transform shadow-inner">
                        📄
                    </div>
                    <div>
                        <p id="file-label-main" class="font-bold text-slate-800 text-base">
                            Klik atau Seret file Excel (.xlsx / .csv) ke sini
                        </p>
                        <p id="file-label-sub" class="text-xs text-slate-400 mt-1">
                            Format yang didukung: XLSX, XLS, CSV
                        </p>
                    </div>
                </div>
            </div>
        </div>

        {{-- SUBMIT BUTTON --}}
        <div class="flex items-center justify-end gap-3 pt-2">
            <button type="submit"
                    class="w-full sm:w-auto px-8 py-3.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl font-bold shadow-md hover:shadow-lg transition flex items-center justify-center gap-2 text-sm">
                <span>🔍</span> Baca Spreadsheet & Validasi Data →
            </button>
        </div>

    </form>

</div>

@push('scripts')
<script>
    function onTypeChange(typeKey) {
        // Toggle schedule options
        const schedOpt = document.getElementById('schedule-options');
        if (typeKey === 'schedule') {
            schedOpt.classList.remove('hidden');
        } else {
            schedOpt.classList.add('hidden');
        }

        // Update download template link
        const btn = document.getElementById('download-template-btn');
        if (btn) {
            btn.href = "{{ url('/admin/import/template') }}/" + typeKey;
        }

        // Highlight selected card visually
        document.querySelectorAll('input[name="type"]').forEach(radio => {
            const card = radio.closest('label');
            if (radio.checked) {
                card.classList.add('border-blue-600', 'bg-blue-50/50', 'shadow-sm');
                card.classList.remove('border-slate-200', 'bg-white');
            } else {
                card.classList.remove('border-blue-600', 'bg-blue-50/50', 'shadow-sm');
                card.classList.add('border-slate-200', 'bg-white');
            }
        });
    }

    function onFileSelected(input) {
        if (input.files && input.files[0]) {
            const file = input.files[0];
            document.getElementById('file-label-main').innerText = "File Terpilih: " + file.name;
            document.getElementById('file-label-sub').innerText = "Ukuran: " + (file.size / 1024 / 1024).toFixed(2) + " MB";
        }
    }
</script>
@endpush

@endsection
