@extends('layouts.admin')

@section('page-title', 'Jadwal')

@php
    $days = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
    $classes = $schedules->pluck('classRoom')->filter()->unique('id')->sortBy('name')->values();
    $scheduleGroups = $schedules->groupBy(fn ($schedule) => $schedule->class_id . '|' . $schedule->day);
@endphp

@section('content')
<div class="space-y-6">
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-slate-900">Jadwal Pelajaran</h2>
            <p class="text-gray-500 mt-1">Klik kode pada tabel untuk melihat detail jadwal dan mengelolanya.</p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <a href="{{ route('admin.import.index', ['type' => 'schedule']) }}" class="bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2.5 rounded-lg font-medium flex items-center gap-2 transition text-sm">
                🗓️ Import Schedule
            </a>
            <a href="{{ route('admin.jadwal.create') }}" class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2.5 rounded-lg font-medium transition text-sm">
                + Tambah Jadwal
            </a>
            <button type="submit" form="bulk-delete-form" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2.5 rounded-lg font-medium transition text-sm" onclick="return submitBulkDelete()">
                🗑️ Hapus Terpilih
            </button>
        </div>
    </div>

    @if(session('success'))
        <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg">
            <ul class="list-disc list-inside">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="GET" action="{{ route('admin.jadwal') }}" class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-6 gap-3">
            <input type="search" name="search" value="{{ $filters['search'] ?? '' }}"
                placeholder="Cari kode, kelas, mapel, atau guru..."
                class="lg:col-span-2 rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500">
            <select name="day" class="rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                <option value="">Semua Hari</option>
                @foreach($days as $day)
                    <option value="{{ $day }}" @selected(($filters['day'] ?? '') === $day)>{{ $day }}</option>
                @endforeach
            </select>
            <select name="class_id" class="rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                <option value="">Semua Kelas</option>
                @foreach($filterClasses as $filterClass)
                    <option value="{{ $filterClass->id }}" @selected(($filters['class_id'] ?? '') == $filterClass->id)>{{ $filterClass->name }}</option>
                @endforeach
            </select>
            <select name="teacher_id" class="rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                <option value="">Semua Guru</option>
                @foreach($filterTeachers as $filterTeacher)
                    <option value="{{ $filterTeacher->id }}" @selected(($filters['teacher_id'] ?? '') == $filterTeacher->id)>{{ $filterTeacher->user?->name ?? 'Tanpa nama' }}</option>
                @endforeach
            </select>
            <select name="subject_id" class="rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                <option value="">Semua Mata Pelajaran</option>
                @foreach($filterSubjects as $filterSubject)
                    <option value="{{ $filterSubject->id }}" @selected(($filters['subject_id'] ?? '') == $filterSubject->id)>{{ $filterSubject->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex items-center gap-2 mt-4">
            <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Cari / Filter</button>
            <a href="{{ route('admin.jadwal') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">Reset</a>
            <span class="ml-auto text-xs text-slate-500">{{ $schedules->count() }} jadwal ditemukan</span>
        </div>
    </form>

    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[1100px] border-collapse">
                <thead>
                    <tr class="bg-slate-100 border-b border-slate-300">
                        <th class="sticky left-0 z-10 bg-slate-100 px-4 py-3 text-left text-xs font-bold uppercase text-slate-600 border-r border-slate-300 w-44">Kelas</th>
                        @foreach($days as $day)
                            <th class="px-3 py-3 text-center text-xs font-bold uppercase text-slate-600 border-r border-slate-300">{{ $day }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse($classes as $class)
                        <tr class="border-b border-slate-200 align-top">
                            <th class="sticky left-0 z-10 bg-white px-4 py-3 text-left border-r border-slate-300">
                                <span class="font-bold text-slate-800">{{ $class->name }}</span>
                                @if($class->room)<span class="block text-xs text-slate-400">{{ $class->room }}</span>@endif
                            </th>
                            @foreach($days as $day)
                                @php $cellSchedules = $scheduleGroups->get($class->id . '|' . $day, collect())->sortBy('start_time'); @endphp
                                <td class="p-2 border-r border-slate-200 bg-slate-50/50 min-w-[125px]">
                                    <div class="space-y-1.5">
                                        @foreach($cellSchedules as $schedule)
                                            @php
                                                $teacherCode = $schedule->teacher?->codeSubjects
                                                    ?->firstWhere('subject_id', $schedule->subject_id)?->code;
                                                $teacherCode = $teacherCode
                                                    ?: trim(explode(',', $schedule->teacher?->teacher_code ?? '')[0] ?? '');
                                                $code = $teacherCode ?: ($schedule->subject?->code ?? 'JAD-' . $schedule->id);
                                                $details = [
                                                    'day' => $schedule->day,
                                                    'time' => \Carbon\Carbon::parse($schedule->start_time)->format('H:i') . ' - ' . \Carbon\Carbon::parse($schedule->end_time)->format('H:i'),
                                                    'class' => $schedule->classRoom?->name ?? '-',
                                                    'room' => $schedule->classRoom?->room ?? '-',
                                                    'subject' => $schedule->subject?->name ?? '-',
                                                    'teacher' => $schedule->teacher?->user?->name ?? '-',
                                                    'teacherCode' => $schedule->teacher?->teacher_code ?? '-',
                                                    'editUrl' => route('admin.jadwal.edit', $schedule),
                                                    'deleteUrl' => route('admin.jadwal.destroy', $schedule),
                                                ];
                                            @endphp
                                            <div class="flex items-start gap-1">
                                                <input type="checkbox" class="row-checkbox mt-2 accent-blue-600" value="{{ $schedule->id }}" aria-label="Pilih jadwal {{ $code }}">
                                                <button type="button"
                                                    class="schedule-code flex-1 rounded-md border border-blue-200 bg-blue-100 hover:bg-blue-200 hover:border-blue-400 px-2 py-2 text-center transition focus:outline-none focus:ring-2 focus:ring-blue-500"
                                                    data-details="{{ base64_encode(json_encode($details)) }}"
                                                    title="Klik untuk melihat detail">
                                                    <span class="block text-sm font-extrabold text-blue-900">{{ $code }}</span>
                                                </button>
                                            </div>
                                        @endforeach
                                    </div>
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($days) + 1 }}" class="px-6 py-12 text-center text-slate-500">Belum ada jadwal.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div id="schedule-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4" role="dialog" aria-modal="true">
    <div class="w-full max-w-lg rounded-2xl bg-white shadow-2xl">
        <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4">
            <h3 class="text-lg font-bold text-slate-900">Detail Jadwal</h3>
            <button type="button" id="close-schedule-modal" class="text-2xl leading-none text-slate-400 hover:text-slate-700">&times;</button>
        </div>
        <div class="grid grid-cols-2 gap-4 px-6 py-5 text-sm">
            <div><p class="text-xs font-semibold uppercase text-slate-400">Hari</p><p id="detail-day" class="mt-1 font-semibold text-slate-800"></p></div>
            <div><p class="text-xs font-semibold uppercase text-slate-400">Jam</p><p id="detail-time" class="mt-1 font-semibold text-slate-800"></p></div>
            <div><p class="text-xs font-semibold uppercase text-slate-400">Kelas</p><p id="detail-class" class="mt-1 font-semibold text-slate-800"></p></div>
            <div><p class="text-xs font-semibold uppercase text-slate-400">Ruangan</p><p id="detail-room" class="mt-1 font-semibold text-slate-800"></p></div>
            <div><p class="text-xs font-semibold uppercase text-slate-400">Mata Pelajaran</p><p id="detail-subject" class="mt-1 font-semibold text-slate-800"></p></div>
            <div><p class="text-xs font-semibold uppercase text-slate-400">Guru</p><p id="detail-teacher" class="mt-1 font-semibold text-slate-800"></p></div>
            <div class="col-span-2"><p class="text-xs font-semibold uppercase text-slate-400">Kode Guru</p><p id="detail-teacher-code" class="mt-1 font-semibold text-slate-800"></p></div>
        </div>
        <div class="flex justify-end gap-3 border-t border-slate-200 px-6 py-4">
            <button type="button" id="close-schedule-modal-bottom" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">Tutup</button>
            <a id="detail-edit" href="#" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">✏️ Edit</a>
            <form id="detail-delete-form" method="POST" class="inline">
                @csrf
                @method('DELETE')
                <button type="submit" class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700">🗑️ Hapus</button>
            </form>
        </div>
    </div>
</div>

<div id="delete-confirmation-modal" class="fixed inset-0 z-[60] hidden items-center justify-center bg-slate-900/50 p-4" role="dialog" aria-modal="true">
    <div class="w-full max-w-md rounded-2xl bg-white shadow-2xl">
        <div class="border-b border-slate-200 px-6 py-4">
            <h3 class="text-lg font-bold text-slate-900">Konfirmasi Hapus Jadwal</h3>
            <p class="mt-1 text-xs text-slate-500">Periksa ringkasan sebelum data dihapus.</p>
        </div>
        <div class="space-y-2 px-6 py-5 text-sm text-slate-700">
            <p><strong>Hari:</strong> <span id="delete-summary-day"></span></p>
            <p><strong>Jam:</strong> <span id="delete-summary-time"></span></p>
            <p><strong>Kelas:</strong> <span id="delete-summary-class"></span></p>
            <p><strong>Mata Pelajaran:</strong> <span id="delete-summary-subject"></span></p>
            <p><strong>Guru:</strong> <span id="delete-summary-teacher"></span></p>
        </div>
        <div class="flex justify-end gap-3 border-t border-slate-200 px-6 py-4">
            <button type="button" id="cancel-delete-confirmation" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">Batal</button>
            <button type="button" id="confirm-delete-schedule" class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700">Ya, Hapus</button>
        </div>
    </div>
</div>

<div id="bulk-delete-confirmation-modal" class="fixed inset-0 z-[60] hidden items-center justify-center bg-slate-900/50 p-4" role="dialog" aria-modal="true">
    <div class="w-full max-w-md rounded-2xl bg-white shadow-2xl">
        <div class="border-b border-slate-200 px-6 py-4">
            <h3 class="text-lg font-bold text-slate-900">Konfirmasi Hapus Jadwal</h3>
            <p class="mt-1 text-xs text-slate-500">Ringkasan data yang akan dihapus.</p>
        </div>
        <div class="px-6 py-5 text-sm text-slate-700">
            <p>Sebanyak <strong id="bulk-delete-count">0</strong> jadwal terpilih akan dihapus.</p>
            <p class="mt-2 text-xs text-rose-600">Sesi terkait dapat ikut terdampak.</p>
        </div>
        <div class="flex justify-end gap-3 border-t border-slate-200 px-6 py-4">
            <button type="button" id="cancel-bulk-delete" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">Batal</button>
            <button type="button" id="confirm-bulk-delete" class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700">Ya, Hapus</button>
        </div>
    </div>
</div>

<form id="bulk-delete-form" method="POST" action="{{ route('admin.jadwal.bulk-destroy') }}" class="hidden">
    @csrf
    <div id="bulk-delete-inputs"></div>
</form>
@endsection

@push('scripts')
<script>
    const modal = document.getElementById('schedule-modal');
    const deleteConfirmationModal = document.getElementById('delete-confirmation-modal');
    const detailDeleteForm = document.getElementById('detail-delete-form');
    const bulkDeleteForm = document.getElementById('bulk-delete-form');
    const bulkDeleteConfirmationModal = document.getElementById('bulk-delete-confirmation-modal');
    let selectedDeleteDetails = null;
    const closeModal = () => {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    };

    document.querySelectorAll('.schedule-code').forEach((button) => {
        button.addEventListener('click', () => {
            const details = JSON.parse(atob(button.dataset.details));
            ['day', 'time', 'class', 'room', 'subject', 'teacher', 'teacherCode'].forEach((key) => {
                document.getElementById('detail-' + key.replace(/[A-Z]/g, (letter) => '-' + letter.toLowerCase())).textContent = details[key];
            });
            document.getElementById('detail-edit').href = details.editUrl;
            detailDeleteForm.action = details.deleteUrl;
            selectedDeleteDetails = details;
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        });
    });

    document.getElementById('close-schedule-modal').addEventListener('click', closeModal);
    document.getElementById('close-schedule-modal-bottom').addEventListener('click', closeModal);
    detailDeleteForm.addEventListener('submit', (event) => {
        event.preventDefault();
        if (!selectedDeleteDetails) return;
        ['day', 'time', 'class', 'subject', 'teacher'].forEach((key) => {
            document.getElementById('delete-summary-' + key).textContent = selectedDeleteDetails[key];
        });
        deleteConfirmationModal.classList.remove('hidden');
        deleteConfirmationModal.classList.add('flex');
    });
    document.getElementById('cancel-delete-confirmation').addEventListener('click', () => {
        deleteConfirmationModal.classList.add('hidden');
        deleteConfirmationModal.classList.remove('flex');
    });
    document.getElementById('confirm-delete-schedule').addEventListener('click', () => detailDeleteForm.submit());
    modal.addEventListener('click', (event) => { if (event.target === modal) closeModal(); });
    document.addEventListener('keydown', (event) => { if (event.key === 'Escape') closeModal(); });

    function submitBulkDelete() {
        const selected = [...document.querySelectorAll('.row-checkbox:checked')];
        if (!selected.length) {
            alert('Pilih minimal satu jadwal.');
            return false;
        }
        document.getElementById('bulk-delete-inputs').innerHTML = selected
            .map((item) => `<input type="hidden" name="selected_ids[]" value="${item.value}">`)
            .join('');
        document.getElementById('bulk-delete-count').textContent = selected.length;
        bulkDeleteConfirmationModal.classList.remove('hidden');
        bulkDeleteConfirmationModal.classList.add('flex');
        return false;
    }
    document.getElementById('cancel-bulk-delete').addEventListener('click', () => {
        bulkDeleteConfirmationModal.classList.add('hidden');
        bulkDeleteConfirmationModal.classList.remove('flex');
    });
    document.getElementById('confirm-bulk-delete').addEventListener('click', () => bulkDeleteForm.submit());
</script>
@endpush
