@extends('layouts.teacher')

@section('title', 'Detail Sesi Mengajar | ClassSync')

@section('page-title', 'Detail Sesi Mengajar')

@section('content')

<div class="max-w-5xl mx-auto space-y-6">

    {{-- ALERT --}}
    @if(session('success'))
        <div class="flex items-center gap-3 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium">
            <span class="w-6 h-6 rounded-full bg-emerald-500 text-white flex items-center justify-center text-xs font-bold shrink-0">✓</span>
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="flex items-center gap-3 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm font-medium">
            <span class="w-6 h-6 rounded-full bg-rose-500 text-white flex items-center justify-center text-xs font-bold shrink-0">!</span>
            {{ session('error') }}
        </div>
    @endif


    {{-- =====================
         HEADER + ACTIONS
    ====================== --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Detail Sesi Mengajar</h1>
            <p class="mt-1 text-sm text-slate-500">Kelola presensi siswa, isikan materi pembelajaran, dan submit sesi ini.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('teacher.sessions') }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-slate-700 text-sm font-semibold hover:bg-slate-50 transition shadow-sm">
                ← Kembali
            </a>

            <a href="{{ route('teacher.session.export', ['classSession' => $classSession->id]) }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold transition shadow-sm shadow-emerald-500/20">
                📊 Export CSV
            </a>
        </div>
    </div>


    {{-- =====================
         SESSION INFO CARD
    ====================== --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
            <div class="flex items-center gap-4">
                <div class="w-14 h-14 rounded-2xl bg-gradient-to-tr from-blue-50 to-indigo-100 text-blue-600 flex items-center justify-center text-2xl font-black border border-blue-100 shrink-0">
                    📖
                </div>
                <div>
                    <h2 class="text-xl font-bold text-slate-900 leading-tight">
                        {{ $classSession->schedule?->subject?->name ?? '-' }}
                    </h2>
                    <p class="text-sm text-slate-500 mt-0.5 font-medium">
                        {{ $classSession->schedule?->classRoom?->name ?? '-' }}
                        @if($classSession->schedule?->classRoom?->room)
                            <span class="text-slate-300 mx-1">•</span>
                            {{ $classSession->schedule->classRoom->room }}
                        @endif
                    </p>
                </div>
            </div>

            @if($classSession->status === 'ongoing')
                <span class="inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 self-start">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    Sedang Berlangsung
                </span>
            @elseif($classSession->status === 'completed')
                <span class="inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs font-bold bg-blue-50 text-blue-700 border border-blue-200 self-start">
                    ✓ Submited / Selesai
                </span>
            @else
                <span class="inline-flex items-center px-4 py-2 rounded-full text-xs font-bold bg-slate-100 text-slate-600 self-start">
                    {{ ucfirst($classSession->status ?? 'Unknown') }}
                </span>
            @endif
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 pt-4 border-t border-slate-100">
            <div>
                <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide mb-1">Tanggal Sesi</p>
                <p class="text-sm font-bold text-slate-800">
                    {{ \Carbon\Carbon::parse($classSession->session_date)->isoFormat('D MMMM Y') }}
                </p>
            </div>
            <div>
                <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide mb-1">Waktu Buka Sesi</p>
                <p class="text-sm font-bold text-slate-800">
                    {{ \Carbon\Carbon::parse($classSession->start_time)->format('H:i') }} WIB
                </p>
            </div>
            <div>
                <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide mb-1">Waktu Submit (End)</p>
                <p class="text-sm font-bold text-slate-800">
                    @if($classSession->end_time && $classSession->status === 'completed')
                        {{ \Carbon\Carbon::parse($classSession->end_time)->format('H:i:s') }} WIB
                    @else
                        <span class="text-amber-600 font-semibold">Belum Submit</span>
                    @endif
                </p>
            </div>
            <div>
                <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide mb-1">Kehadiran Siswa</p>
                @php
                    $hadirCount = $classSession->attendances->whereIn('status', ['hadir','present'])->count();
                    $totalCount = $students->count();
                @endphp
                <p class="text-sm font-bold text-slate-800">
                    <span class="text-emerald-600">{{ $hadirCount }}</span>
                    <span class="text-slate-400 font-normal"> / {{ $totalCount }} siswa</span>
                </p>
            </div>
        </div>

        @if($classSession->material || $classSession->notes)
            <div class="pt-4 border-t border-slate-100 bg-slate-50/80 rounded-xl p-4 space-y-2">
                @if($classSession->material)
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Materi Pembelajaran</p>
                        <p class="text-sm font-semibold text-slate-800 mt-0.5">{{ $classSession->material }}</p>
                    </div>
                @endif
                @if($classSession->notes)
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Catatan Tambahan</p>
                        <p class="text-xs text-slate-600 mt-0.5">{{ $classSession->notes }}</p>
                    </div>
                @endif
            </div>
        @endif
    </div>


    {{-- =====================
         FORM SUBMIT SESI (IF ONGOING)
    ====================== --}}
    @if($classSession->status === 'ongoing')
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-4">
            <div class="border-b border-slate-100 pb-3 flex items-center justify-between">
                <div>
                    <h3 class="text-lg font-bold text-slate-900">Form Submit Sesi Mengajar</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Isikan materi pembelajaran sebelum melakukan submit sesi kelas ini.</p>
                </div>
                <span class="px-3 py-1 rounded-full text-xs font-bold bg-blue-50 text-blue-700">
                    Langkah Terakhir
                </span>
            </div>

            <form method="POST" action="{{ route('teacher.session.finish', ['classSession' => $classSession->id]) }}" class="space-y-4">
                @csrf

                <div>
                    <label for="material" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">
                        Materi Pembelajaran <span class="text-rose-500">*</span>
                    </label>
                    <div class="flex gap-2">
                        <input
                            type="text"
                            id="material"
                            name="material"
                            value="{{ old('material', $classSession->material) }}"
                            required
                            placeholder="Contoh: Bab 3 - Persamaan Kuadrat dan Penerapannya..."
                            class="min-w-0 flex-1 px-4 py-3 rounded-xl border border-slate-200 bg-slate-50 text-slate-900 text-sm font-medium focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition"
                        />
                        <button type="button" data-speech-target="material" aria-label="Dikte materi" title="Dikte materi" class="speech-button inline-flex w-12 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-slate-50 text-lg text-slate-600 hover:bg-blue-50 hover:text-blue-600 transition">🎙️</button>
                    </div>
                    @error('material')
                        <p class="text-xs text-rose-600 mt-1 font-semibold">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="notes" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">
                        Catatan Sesi (Opsional)
                    </label>
                    <div class="flex gap-2">
                        <textarea
                            id="notes"
                            name="notes"
                            rows="2"
                            placeholder="Contoh: Tugas mandiri dikumpulkan minggu depan, dsb..."
                            class="min-w-0 flex-1 px-4 py-3 rounded-xl border border-slate-200 bg-slate-50 text-slate-900 text-sm font-medium focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition"
                        >{{ old('notes', $classSession->notes) }}</textarea>
                        <button type="button" data-speech-target="notes" aria-label="Dikte catatan" title="Dikte catatan" class="speech-button inline-flex w-12 shrink-0 items-center justify-center self-start rounded-xl border border-slate-200 bg-slate-50 text-lg text-slate-600 hover:bg-blue-50 hover:text-blue-600 transition">🎙️</button>
                    </div>
                </div>

                <div class="pt-2 flex justify-end">
                    <button
                        type="submit"
                        class="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm transition shadow-md shadow-blue-500/20 active:scale-[0.98]">
                        🚀 Submit Sesi Mengajar
                    </button>
                </div>
            </form>
        </div>
    @endif


    {{-- =====================
         ATTENDANCE TABLE
    ====================== --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h3 class="text-base font-bold text-slate-900">Daftar Presensi Siswa</h3>
                <p class="text-xs text-slate-500 mt-0.5">Klik tag status untuk mengubah presensi siswa</p>
            </div>
            <span class="px-3 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-600 border border-slate-200">
                {{ $totalCount }} Siswa Terdaftar
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-100">
                        <th class="px-6 py-3.5 text-left text-xs font-bold text-slate-400 uppercase tracking-wider w-10">No</th>
                        <th class="px-6 py-3.5 text-left text-xs font-bold text-slate-400 uppercase tracking-wider">Nama Siswa</th>
                        <th class="px-6 py-3.5 text-left text-xs font-bold text-slate-400 uppercase tracking-wider">Waktu Presensi</th>
                        <th class="px-6 py-3.5 text-left text-xs font-bold text-slate-400 uppercase tracking-wider">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($students as $index => $student)
                        @php
                            $attendance = $classSession->attendances
                                ->where('student_id', $student->id)
                                ->first();

                            $status = $attendance?->status ?? 'hadir';
                        @endphp

                        <tr class="hover:bg-slate-50/60 transition" data-student-row data-status="{{ $status }}" data-student-name="{{ $student->name }}">
                            {{-- NO --}}
                            <td class="px-6 py-4 text-sm text-slate-400 font-medium">
                                {{ $index + 1 }}
                            </td>

                            {{-- STUDENT --}}
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-full bg-slate-100 text-slate-600 flex items-center justify-center text-xs font-bold shrink-0">
                                        {{ strtoupper(substr($student->name, 0, 1)) }}
                                    </div>
                                    <div>
                                        <p class="text-sm font-semibold text-slate-900">{{ $student->name }}</p>
                                        @if($student->nis)
                                            <p class="text-xs text-slate-400">NIS: {{ $student->nis }}</p>
                                        @endif
                                    </div>
                                </div>
                            </td>

                            {{-- WAKTU --}}
                            <td class="px-6 py-4 text-sm text-slate-500">
                                @if($attendance?->attendance_time)
                                    {{ $attendance->attendance_time->format('H:i') }} WIB
                                @else
                                    <span class="text-slate-300">—</span>
                                @endif
                            </td>

                            {{-- STATUS TAGS --}}
                            <td class="px-6 py-4">
                                <div class="flex flex-wrap items-center gap-1.5">

                                    {{-- HADIR --}}
                                    <form method="POST" action="{{ route('teacher.session.attendance', ['classSession' => $classSession->id]) }}">
                                        @csrf
                                        <input type="hidden" name="student_id" value="{{ $student->id }}">
                                        <input type="hidden" name="status" value="hadir">
                                        <button type="submit" title="Tandai Hadir" data-status-button="hadir"
                                            class="status-button px-3 py-1.5 rounded-lg text-xs font-bold border transition whitespace-nowrap
                                            {{ in_array($status, ['hadir','present'])
                                                ? 'bg-emerald-500 text-white border-emerald-500 shadow-sm'
                                                : 'bg-white text-emerald-600 border-emerald-300 hover:bg-emerald-50' }}">
                                            Hadir
                                        </button>
                                    </form>

                                    {{-- IZIN --}}
                                    <form method="POST" action="{{ route('teacher.session.attendance', ['classSession' => $classSession->id]) }}">
                                        @csrf
                                        <input type="hidden" name="student_id" value="{{ $student->id }}">
                                        <input type="hidden" name="status" value="izin">
                                        <button type="submit" title="Tandai Izin" data-status-button="izin"
                                            class="status-button px-3 py-1.5 rounded-lg text-xs font-bold border transition whitespace-nowrap
                                            {{ $status === 'izin'
                                                ? 'bg-blue-500 text-white border-blue-500 shadow-sm'
                                                : 'bg-white text-blue-600 border-blue-300 hover:bg-blue-50' }}">
                                            Izin
                                        </button>
                                    </form>

                                    {{-- SAKIT --}}
                                    <form method="POST" action="{{ route('teacher.session.attendance', ['classSession' => $classSession->id]) }}">
                                        @csrf
                                        <input type="hidden" name="student_id" value="{{ $student->id }}">
                                        <input type="hidden" name="status" value="sakit">
                                        <button type="submit" title="Tandai Sakit" data-status-button="sakit"
                                            class="status-button px-3 py-1.5 rounded-lg text-xs font-bold border transition whitespace-nowrap
                                            {{ $status === 'sakit'
                                                ? 'bg-amber-500 text-white border-amber-500 shadow-sm'
                                                : 'bg-white text-amber-600 border-amber-300 hover:bg-amber-50' }}">
                                            Sakit
                                        </button>
                                    </form>

                                    {{-- ALFA --}}
                                    <form method="POST" action="{{ route('teacher.session.attendance', ['classSession' => $classSession->id]) }}">
                                        @csrf
                                        <input type="hidden" name="student_id" value="{{ $student->id }}">
                                        <input type="hidden" name="status" value="alfa">
                                        <button type="submit" title="Tandai Alfa" data-status-button="alfa"
                                            class="status-button px-3 py-1.5 rounded-lg text-xs font-bold border transition whitespace-nowrap
                                            {{ in_array($status, ['alfa','absent'])
                                                ? 'bg-rose-500 text-white border-rose-500 shadow-sm'
                                                : 'bg-white text-rose-600 border-rose-300 hover:bg-rose-50' }}">
                                            Alfa
                                        </button>
                                    </form>

                                    {{-- TERLAMBAT --}}
                                    <form method="POST" action="{{ route('teacher.session.attendance', ['classSession' => $classSession->id]) }}">
                                        @csrf
                                        <input type="hidden" name="student_id" value="{{ $student->id }}">
                                        <input type="hidden" name="status" value="late">
                                        <button type="submit" title="Tandai Terlambat" data-status-button="terlambat"
                                            class="status-button px-3 py-1.5 rounded-lg text-xs font-bold border transition whitespace-nowrap
                                            {{ in_array($status, ['terlambat','late'])
                                                ? 'bg-orange-500 text-white border-orange-500 shadow-sm'
                                                : 'bg-white text-orange-600 border-orange-300 hover:bg-orange-50' }}">
                                            Terlambat
                                        </button>
                                    </form>
                                </div>
                            </td>

                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-16 text-center">
                                <div class="flex flex-col items-center gap-3">
                                    <div class="w-14 h-14 rounded-2xl bg-slate-100 flex items-center justify-center text-3xl">👤</div>
                                    <p class="text-sm font-semibold text-slate-500">Belum ada siswa terdaftar di kelas ini.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>

<div id="attendance-overview" class="fixed inset-0 z-[60] hidden items-center justify-center bg-slate-900/50 p-4" role="dialog" aria-modal="true" aria-labelledby="overview-title">
    <div class="w-full max-w-2xl max-h-[90vh] overflow-y-auto rounded-2xl bg-white shadow-2xl">
        <div class="flex items-start justify-between border-b border-slate-200 p-5">
            <div>
                <h3 id="overview-title" class="font-bold text-slate-900">Konfirmasi Submit Sesi</h3>
                <p class="mt-1 text-xs text-slate-500">Pastikan materi dan status presensi siswa sudah benar.</p>
            </div>
            <button type="button" data-close-overview class="text-2xl leading-none text-slate-400 hover:text-slate-700" aria-label="Tutup overview">&times;</button>
        </div>
        <div class="space-y-4 p-5">
            <div class="grid grid-cols-2 gap-3 text-sm sm:grid-cols-5">
                <div class="rounded-lg bg-emerald-50 p-3 text-emerald-800">Hadir: <strong id="overview-hadir">0</strong></div>
                <div class="rounded-lg bg-orange-50 p-3 text-orange-800">Terlambat: <strong id="overview-terlambat">0</strong></div>
                <div class="rounded-lg bg-slate-100 p-3 text-slate-700">Sakit: <strong id="overview-sakit">0</strong></div>
                <div class="rounded-lg bg-blue-50 p-3 text-blue-800">Izin: <strong id="overview-izin">0</strong></div>
                <div class="rounded-lg bg-rose-50 p-3 text-rose-800">Alfa: <strong id="overview-alfa">0</strong></div>
            </div>
            <div class="space-y-2 rounded-xl bg-slate-50 p-4 text-sm text-slate-700">
                <p><strong>Materi:</strong> <span id="overview-material">-</span></p>
                <p><strong>Catatan:</strong> <span id="overview-notes">-</span></p>
            </div>
            <div class="space-y-1 text-xs text-slate-600">
                <p><strong>Siswa Terlambat:</strong> <span id="overview-terlambat-names">-</span></p>
                <p><strong>Siswa Sakit:</strong> <span id="overview-sakit-names">-</span></p>
                <p><strong>Siswa Izin:</strong> <span id="overview-izin-names">-</span></p>
                <p><strong>Siswa Alfa:</strong> <span id="overview-alfa-names">-</span></p>
            </div>
        </div>
        <div class="flex justify-end gap-3 border-t border-slate-200 p-5">
            <button type="button" data-close-overview class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Periksa Lagi</button>
            <button type="button" id="confirm-session-submit" class="rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-bold text-white hover:bg-blue-700">Konfirmasi & Submit</button>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const statusLabels = {
        hadir: 'Hadir',
        present: 'Hadir',
        terlambat: 'Terlambat',
        late: 'Terlambat',
        sakit: 'Sakit',
        izin: 'Izin',
        alfa: 'Alfa',
        absent: 'Alfa'
    };

    function updateOverview() {
        const counts = { hadir: 0, terlambat: 0, sakit: 0, izin: 0, alfa: 0 };
        const names = { terlambat: [], sakit: [], izin: [], alfa: [] };
        document.querySelectorAll('[data-student-row]').forEach(function (row) {
            const status = row.dataset.status || 'hadir';
            const normalized = statusLabels[status] === 'Terlambat' ? 'terlambat'
                : statusLabels[status] === 'Sakit' ? 'sakit'
                : statusLabels[status] === 'Izin' ? 'izin'
                : statusLabels[status] === 'Alfa' ? 'alfa' : 'hadir';
            counts[normalized]++;
            if (names[normalized]) names[normalized].push(row.dataset.studentName);
        });
        Object.keys(counts).forEach(function (key) {
            const element = document.getElementById('overview-' + key);
            if (element) element.textContent = counts[key];
        });
        ['terlambat', 'alfa', 'sakit', 'izin'].forEach(function (key) {
            const element = document.getElementById('overview-' + key + '-names');
            if (element) element.textContent = names[key].join(', ') || '-';
        });
        document.getElementById('overview-material').textContent = document.getElementById('material')?.value || '-';
        document.getElementById('overview-notes').textContent = document.getElementById('notes')?.value || '-';
    }

    const sessionForm = document.querySelector('form[action*="/finish"]');
    const overview = document.getElementById('attendance-overview');

    document.querySelectorAll('[data-student-row] form').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            const button = form.querySelector('[data-status-button]');
            const row = form.closest('[data-student-row]');
            const token = form.querySelector('input[name="_token"]').value;
            const body = new URLSearchParams(new FormData(form));

            fetch(form.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': token
                },
                body: body
            }).then(function (response) {
                if (!response.ok) throw new Error('Gagal menyimpan presensi.');
                return response.json();
            }).then(function (result) {
                row.dataset.status = result.status;
                const buttonStyles = {
                    hadir: ['bg-emerald-500', 'border-emerald-500', 'text-emerald-600', 'border-emerald-300', 'hover:bg-emerald-50'],
                    izin: ['bg-blue-500', 'border-blue-500', 'text-blue-600', 'border-blue-300', 'hover:bg-blue-50'],
                    sakit: ['bg-amber-500', 'border-amber-500', 'text-amber-600', 'border-amber-300', 'hover:bg-amber-50'],
                    alfa: ['bg-rose-500', 'border-rose-500', 'text-rose-600', 'border-rose-300', 'hover:bg-rose-50'],
                    absent: ['bg-rose-500', 'border-rose-500', 'text-rose-600', 'border-rose-300', 'hover:bg-rose-50'],
                    terlambat: ['bg-orange-500', 'border-orange-500', 'text-orange-600', 'border-orange-300', 'hover:bg-orange-50'],
                    late: ['bg-orange-500', 'border-orange-500', 'text-orange-600', 'border-orange-300', 'hover:bg-orange-50']
                };
                const normalizedResultStatus = result.status === 'present'
                    ? 'hadir'
                    : result.status === 'late'
                        ? 'terlambat'
                        : result.status === 'absent'
                            ? 'alfa'
                            : result.status;
                const activeStyle = buttonStyles[normalizedResultStatus] || buttonStyles.alfa;
                row.querySelectorAll('[data-status-button]').forEach(function (statusButton) {
                    const buttonStatus = statusButton.dataset.statusButton;
                    const style = buttonStyles[buttonStatus] || buttonStyles.alfa;
                    statusButton.classList.remove(
                        'bg-white', 'text-emerald-600', 'border-emerald-300', 'hover:bg-emerald-50',
                        'text-blue-600', 'border-blue-300', 'hover:bg-blue-50',
                        'text-amber-600', 'border-amber-300', 'hover:bg-amber-50',
                        'text-rose-600', 'border-rose-300', 'hover:bg-rose-50',
                        'text-orange-600', 'border-orange-300', 'hover:bg-orange-50',
                        'bg-emerald-500', 'bg-blue-500', 'bg-amber-500', 'bg-rose-500', 'bg-orange-500',
                        'border-emerald-500', 'border-blue-500', 'border-amber-500', 'border-rose-500', 'border-orange-500',
                        'text-white', 'shadow-sm'
                    );
                    if (buttonStatus === normalizedResultStatus) {
                        statusButton.classList.add(activeStyle[0], activeStyle[1], 'text-white', 'shadow-sm');
                    } else {
                        statusButton.classList.add('bg-white', style[2], style[3], style[4]);
                    }
                });
                updateOverview();
            }).catch(function (error) {
                window.alert(error.message);
            });
        });
    });

    document.querySelectorAll('#material, #notes').forEach(function (input) {
        input.addEventListener('input', updateOverview);
    });

    const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
    const subjectName = @json(strtolower($classSession->schedule?->subject?->name ?? ''));
    const isEnglishSubject = subjectName.includes('english') || subjectName.includes('bahasa inggris');
    const speechLanguages = isEnglishSubject ? ['en-US', 'id-ID'] : ['id-ID', 'en-US'];

    document.querySelectorAll('[data-speech-target]').forEach(function (button) {
        if (!SpeechRecognition) {
            button.title = 'Dikte tidak didukung browser ini';
            button.addEventListener('click', function () {
                window.alert('Fitur dikte tidak didukung oleh browser ini. Gunakan Chrome atau Microsoft Edge.');
            });
            return;
        }

        button.addEventListener('click', function () {
            const target = document.getElementById(button.dataset.speechTarget);
            button.disabled = true;
            button.classList.add('bg-blue-100', 'text-blue-700', 'animate-pulse');

            let fallbackStarted = false;
            const startRecognition = function (language, allowFallback) {
                const recognition = new SpeechRecognition();
                let receivedResult = false;
                recognition.lang = language;
                recognition.interimResults = false;
                recognition.continuous = false;
                recognition.onresult = function (event) {
                    receivedResult = true;
                    const transcript = event.results[0][0].transcript;
                    target.value = target.value.trim()
                        ? `${target.value.trim()} ${transcript}`
                        : transcript;
                    target.dispatchEvent(new Event('input', { bubbles: true }));
                };
                recognition.onerror = function (event) {
                    const canRetry = allowFallback
                        && !fallbackStarted
                        && ['no-speech', 'language-not-supported'].includes(event.error);
                    if (canRetry) {
                        fallbackStarted = true;
                        startRecognition(speechLanguages[1], false);
                    } else if (event.error !== 'aborted' && event.error !== 'no-speech') {
                        window.alert(`Dikte gagal: ${event.error}. Pastikan izin mikrofon sudah diberikan.`);
                    }
                };
                recognition.onend = function () {
                    if (allowFallback && !receivedResult && !fallbackStarted) {
                        fallbackStarted = true;
                        startRecognition(speechLanguages[1], false);
                        return;
                    }
                    button.disabled = false;
                    button.classList.remove('bg-blue-100', 'text-blue-700', 'animate-pulse');
                };
                recognition.start();
            };
            startRecognition(speechLanguages[0], true);
        });
    });

    if (sessionForm && overview) {
        let confirmedSubmit = false;
        sessionForm.addEventListener('submit', function (event) {
            if (confirmedSubmit) return;
            event.preventDefault();
            updateOverview();
            overview.classList.remove('hidden');
            overview.classList.add('flex');
        });

        overview.querySelectorAll('[data-close-overview]').forEach(function (button) {
            button.addEventListener('click', function () {
                overview.classList.add('hidden');
                overview.classList.remove('flex');
            });
        });

        document.getElementById('confirm-session-submit').addEventListener('click', function () {
            confirmedSubmit = true;
            sessionForm.submit();
        });
    }

    updateOverview();
});
</script>
@endpush

@endsection