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
                    <input
                        type="text"
                        id="material"
                        name="material"
                        value="{{ old('material', $classSession->material) }}"
                        required
                        placeholder="Contoh: Bab 3 - Persamaan Kuadrat dan Penerapannya..."
                        class="w-full px-4 py-3 rounded-xl border border-slate-200 bg-slate-50 text-slate-900 text-sm font-medium focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition"
                    />
                    @error('material')
                        <p class="text-xs text-rose-600 mt-1 font-semibold">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="notes" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">
                        Catatan Sesi (Opsional)
                    </label>
                    <textarea
                        id="notes"
                        name="notes"
                        rows="2"
                        placeholder="Contoh: Tugas mandiri dikumpulkan minggu depan, dsb..."
                        class="w-full px-4 py-3 rounded-xl border border-slate-200 bg-slate-50 text-slate-900 text-sm font-medium focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition"
                    >{{ old('notes', $classSession->notes) }}</textarea>
                </div>

                <div class="pt-2 flex justify-end">
                    <button
                        type="submit"
                        onclick="return confirm('Apakah Anda yakin ingin submit sesi kelas ini? Waktu submit akan dicatat sekarang.')"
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
                                            class="px-3 py-1.5 rounded-lg text-xs font-bold border transition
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
                                            class="px-3 py-1.5 rounded-lg text-xs font-bold border transition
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
                                            class="px-3 py-1.5 rounded-lg text-xs font-bold border transition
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
                                            class="px-3 py-1.5 rounded-lg text-xs font-bold border transition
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
                                        <input type="hidden" name="status" value="terlambat">
                                        <button type="submit" title="Tandai Terlambat" data-status-button="terlambat"
                                            class="px-3 py-1.5 rounded-lg text-xs font-bold border transition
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

<div id="attendance-overview" class="max-w-5xl mx-auto mt-6 bg-blue-50 border border-blue-200 rounded-2xl p-5">
    <h3 class="font-bold text-blue-900">Overview sebelum submit</h3>
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mt-3 text-sm">
        <div>Hadir: <strong id="overview-hadir">0</strong></div>
        <div>Terlambat: <strong id="overview-terlambat">0</strong></div>
        <div>Sakit: <strong id="overview-sakit">0</strong></div>
        <div>Izin: <strong id="overview-izin">0</strong></div>
        <div>Alfa: <strong id="overview-alfa">0</strong></div>
    </div>
    <p class="mt-3 text-xs text-blue-800"><strong>Materi:</strong> <span id="overview-material">-</span></p>
    <p class="text-xs text-blue-800"><strong>Catatan:</strong> <span id="overview-notes">-</span></p>
    <p class="mt-2 text-xs text-blue-800"><strong>Siswa Alfa:</strong> <span id="overview-alfa-names">-</span></p>
    <p class="text-xs text-blue-800"><strong>Siswa Sakit:</strong> <span id="overview-sakit-names">-</span></p>
    <p class="text-xs text-blue-800"><strong>Siswa Izin:</strong> <span id="overview-izin-names">-</span></p>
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
        const names = { sakit: [], izin: [], alfa: [] };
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
        ['alfa', 'sakit', 'izin'].forEach(function (key) {
            const element = document.getElementById('overview-' + key + '-names');
            if (element) element.textContent = names[key].join(', ') || '-';
        });
        document.getElementById('overview-material').textContent = document.getElementById('material')?.value || '-';
        document.getElementById('overview-notes').textContent = document.getElementById('notes')?.value || '-';
    }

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
                row.querySelectorAll('[data-status-button]').forEach(function (statusButton) {
                    statusButton.classList.remove('bg-emerald-500', 'text-white', 'border-emerald-500', 'bg-blue-500', 'border-blue-500', 'bg-amber-500', 'border-amber-500', 'bg-rose-500', 'border-rose-500', 'bg-orange-500', 'border-orange-500');
                    if (statusButton.dataset.statusButton === result.status) {
                        statusButton.classList.add(
                            result.status === 'hadir' ? 'bg-emerald-500' :
                            result.status === 'izin' ? 'bg-blue-500' :
                            result.status === 'sakit' ? 'bg-amber-500' :
                            result.status === 'terlambat' ? 'bg-orange-500' : 'bg-rose-500',
                            'text-white',
                            result.status === 'hadir' ? 'border-emerald-500' :
                            result.status === 'izin' ? 'border-blue-500' :
                            result.status === 'sakit' ? 'border-amber-500' :
                            result.status === 'terlambat' ? 'border-orange-500' : 'border-rose-500'
                        );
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
    updateOverview();
});
</script>
@endpush

@endsection