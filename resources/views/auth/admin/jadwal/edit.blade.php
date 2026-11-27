@extends('layouts.admin')

@section('page-title', 'Edit Jadwal')

@section('content')

<div class="max-w-3xl">

    <div class="mb-6">

        <h2 class="text-2xl font-bold text-slate-900">
            Edit Jadwal
        </h2>

        <p class="text-slate-500 mt-1">
            Perbarui data jadwal pelajaran.
        </p>

    </div>


    @if($errors->any())

        <div class="mb-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-red-700">

            <ul class="list-disc list-inside">

                @foreach($errors->all() as $error)

                    <li>{{ $error }}</li>

                @endforeach

            </ul>

        </div>

    @endif


    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">

        <form id="edit-schedule-form" method="POST"
              action="{{ route('admin.jadwal.update', $schedule) }}">

            @csrf

            @method('PUT')


            <div class="space-y-5">


                <div>

                    <label for="teacher-search" class="block text-sm font-medium text-slate-700 mb-2">

                        Guru

                    </label>

                    <input type="text"
                           id="teacher-search"
                           list="teacher-options"
                           placeholder="Ketik nama guru untuk mencari..."
                           autocomplete="off"
                           required
                           class="w-full rounded-lg border-slate-300 px-4 py-2.5 text-sm focus:border-blue-500 focus:ring-blue-500">
                    <input type="hidden" name="teacher_id" id="teacher-id" value="{{ old('teacher_id', $schedule->teacher_id) }}">
                    <input type="hidden" name="subject_id" id="subject-id" value="{{ old('subject_id', $schedule->subject_id) }}">
                    <datalist id="teacher-options">
                        @foreach($teacherOptions as $option)
                            <option value="{{ $option['teacher_name'] }} — {{ $option['code'] }} — {{ $option['subject_name'] }}" data-id="{{ $option['teacher_id'] }}" data-subject-id="{{ $option['subject_id'] }}" data-subject="{{ $option['subject_name'] }}"></option>
                        @endforeach
                    </datalist>

                </div>


                <div>

                    <label for="class-search" class="block text-sm font-medium text-slate-700 mb-2">

                        Kelas

                    </label>

                    <input type="text"
                           id="class-search"
                           list="class-options"
                           placeholder="Ketik nama kelas untuk mencari..."
                           autocomplete="off"
                           required
                           class="w-full rounded-lg border-slate-300 px-4 py-2.5 text-sm focus:border-blue-500 focus:ring-blue-500">
                    <input type="hidden" name="class_id" id="class-id" value="{{ old('class_id', $schedule->class_id) }}">
                    <datalist id="class-options">
                        @foreach($classes as $class)
                            <option value="{{ $class->name }}{{ $class->room ? ' — '.$class->room : '' }} [ID: {{ $class->id }}]" data-id="{{ $class->id }}"></option>
                        @endforeach
                    </datalist>

                </div>


                <div class="rounded-lg bg-slate-50 border border-slate-200 px-4 py-3">
                    <p class="text-sm font-medium text-slate-700">Mata Pelajaran</p>
                    <p id="teacher-subject" class="text-sm text-slate-600 mt-1">Otomatis mengikuti guru yang dipilih (Umum jika belum diatur).</p>
                </div>


                <div>

                    <label for="schedule-day" class="block text-sm font-medium text-slate-700 mb-2">

                        Hari

                    </label>

                    <select id="schedule-day" name="day"
                            required
                            class="w-full rounded-lg border-slate-300 px-4 py-2.5 text-sm focus:border-blue-500 focus:ring-blue-500">

                        @foreach($days as $day)

                            <option value="{{ $day }}"
                                {{ old('day', $schedule->day) == $day ? 'selected' : '' }}>

                                {{ $day }}

                            </option>

                        @endforeach

                    </select>

                </div>


                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

                    <div>

                        <label for="schedule-start-time" class="block text-sm font-medium text-slate-700 mb-2">

                            Jam Mulai

                        </label>

                        <input type="time"
                               id="schedule-start-time"
                               name="start_time"
                               value="{{ old('start_time', \Carbon\Carbon::parse($schedule->start_time)->format('H:i')) }}"
                               required
                               class="w-full rounded-lg border-slate-300 px-4 py-2.5 text-sm focus:border-blue-500 focus:ring-blue-500">

                    </div>


                    <div>

                        <label for="schedule-end-time" class="block text-sm font-medium text-slate-700 mb-2">

                            Jam Selesai

                        </label>

                        <input type="time"
                               id="schedule-end-time"
                               name="end_time"
                               value="{{ old('end_time', \Carbon\Carbon::parse($schedule->end_time)->format('H:i')) }}"
                               required
                               class="w-full rounded-lg border-slate-300 px-4 py-2.5 text-sm focus:border-blue-500 focus:ring-blue-500">

                    </div>

                </div>


                <div class="flex items-center gap-3 pt-4">

                    <button type="submit" id="open-edit-confirmation"
                            class="rounded-lg bg-blue-600 px-5 py-2.5 font-semibold
                                   text-white transition hover:bg-blue-700">

                        Simpan Perubahan

                    </button>


                    <a href="{{ route('admin.jadwal') }}"
                       class="rounded-lg border border-slate-300 bg-white px-5 py-2.5
                              font-semibold text-slate-700 transition hover:bg-slate-50">

                        Batal

                    </a>

                    <button type="button" id="open-delete-confirmation"
                            form="delete-schedule-form"
                            class="rounded-lg bg-red-600 px-5 py-2.5 font-semibold text-white transition hover:bg-red-700"
                            >
                        Hapus Jadwal
                    </button>

                </div>

            </div>

        </form>

        <form id="delete-schedule-form" method="POST" action="{{ route('admin.jadwal.destroy', $schedule) }}" class="hidden">
            @csrf
            @method('DELETE')
        </form>

    </div>

</div>

<div id="delete-confirmation-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4" role="dialog" aria-modal="true">
    <div class="w-full max-w-md rounded-2xl bg-white shadow-2xl">
        <div class="border-b border-slate-200 px-6 py-4">
            <h3 class="text-lg font-bold text-slate-900">Konfirmasi Hapus Jadwal</h3>
            <p class="mt-1 text-xs text-slate-500">Jadwal berikut akan dihapus.</p>
        </div>
        <div class="space-y-2 px-6 py-5 text-sm text-slate-700">
            <p><strong>Guru:</strong> {{ $schedule->teacher?->user?->name ?? '-' }}</p>
            <p><strong>Kelas:</strong> {{ $schedule->classRoom?->name ?? '-' }}</p>
            <p><strong>Mata Pelajaran:</strong> {{ $schedule->subject?->name ?? '-' }}</p>
            <p><strong>Hari:</strong> {{ $schedule->day }}</p>
            <p><strong>Jam:</strong> {{ \Carbon\Carbon::parse($schedule->start_time)->format('H:i') }} - {{ \Carbon\Carbon::parse($schedule->end_time)->format('H:i') }}</p>
        </div>
        <div class="flex justify-end gap-3 border-t border-slate-200 px-6 py-4">
            <button type="button" id="cancel-delete-confirmation" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">Batal</button>
            <button type="button" id="confirm-delete-schedule" class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700">Ya, Hapus</button>
        </div>
    </div>
</div>

<div id="edit-confirmation-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4" role="dialog" aria-modal="true">
    <div class="w-full max-w-md rounded-2xl bg-white shadow-2xl">
        <div class="border-b border-slate-200 px-6 py-4">
            <h3 class="text-lg font-bold text-slate-900">Konfirmasi Perubahan Jadwal</h3>
            <p class="mt-1 text-xs text-slate-500">Pastikan data berikut sudah benar sebelum disimpan.</p>
        </div>
        <div class="space-y-2 px-6 py-5 text-sm text-slate-700">
            <p><strong>Guru:</strong> <span id="edit-summary-teacher"></span></p>
            <p><strong>Kelas:</strong> <span id="edit-summary-class"></span></p>
            <p><strong>Mata Pelajaran:</strong> <span id="edit-summary-subject"></span></p>
            <p><strong>Hari:</strong> <span id="edit-summary-day"></span></p>
            <p><strong>Jam:</strong> <span id="edit-summary-time"></span></p>
        </div>
        <div class="flex justify-end gap-3 border-t border-slate-200 px-6 py-4">
            <button type="button" id="cancel-edit-confirmation" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">Periksa Lagi</button>
            <button type="button" id="confirm-edit-schedule" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Konfirmasi & Simpan</button>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
    const teacherSearch = document.getElementById('teacher-search');
    const classSearch = document.getElementById('class-search');
    const teacherId = document.getElementById('teacher-id');
    const subjectId = document.getElementById('subject-id');
    const classId = document.getElementById('class-id');
    const subjectLabel = document.getElementById('teacher-subject');
    const editForm = document.getElementById('edit-schedule-form');
    const editConfirmationModal = document.getElementById('edit-confirmation-modal');
    const deleteForm = document.getElementById('delete-schedule-form');
    const deleteConfirmationModal = document.getElementById('delete-confirmation-modal');

    function syncSearchValue(input, listId, hiddenInput) {
        const match = [...document.getElementById(listId).options]
            .find(option => option.value === input.value);
        hiddenInput.value = match?.dataset.id ?? '';
        input.setCustomValidity(match ? '' : 'Pilih data dari daftar pencarian.');
        return match;
    }

    function updateTeacherSubject() {
        const selected = syncSearchValue(teacherSearch, 'teacher-options', teacherId);
        subjectId.value = selected?.dataset.subjectId ?? '';
        subjectLabel.textContent = selected?.dataset.subject
            ? `Otomatis: ${selected.dataset.subject}`
            : 'Otomatis mengikuti guru yang dipilih (Umum jika belum diatur).';
    }

    teacherSearch.addEventListener('input', updateTeacherSubject);
    classSearch.addEventListener('input', () => syncSearchValue(classSearch, 'class-options', classId));

    function restoreSearchValue(input, listId, hiddenInput) {
        const option = [...document.getElementById(listId).options]
            .find(item => item.dataset.id === hiddenInput.value);
        if (option) input.value = option.value;
    }

    const selectedTeacherOption = [...document.getElementById('teacher-options').options]
        .find(item => item.dataset.id === teacherId.value && item.dataset.subjectId === subjectId.value);
    if (selectedTeacherOption) teacherSearch.value = selectedTeacherOption.value;
    restoreSearchValue(classSearch, 'class-options', classId);
    updateTeacherSubject();

    editForm.addEventListener('submit', (event) => {
        event.preventDefault();
        document.getElementById('edit-summary-teacher').textContent = teacherSearch.value || '-';
        document.getElementById('edit-summary-class').textContent = classSearch.value || '-';
        document.getElementById('edit-summary-subject').textContent = subjectLabel.textContent.replace('Otomatis: ', '') || '-';
        document.getElementById('edit-summary-day').textContent = editForm.elements.day.value || '-';
        document.getElementById('edit-summary-time').textContent = `${editForm.elements.start_time.value || '-'} - ${editForm.elements.end_time.value || '-'}`;
        editConfirmationModal.classList.remove('hidden');
        editConfirmationModal.classList.add('flex');
    });
    document.getElementById('cancel-edit-confirmation').addEventListener('click', () => {
        editConfirmationModal.classList.add('hidden');
        editConfirmationModal.classList.remove('flex');
    });
    document.getElementById('confirm-edit-schedule').addEventListener('click', () => editForm.submit());
    document.getElementById('open-delete-confirmation').addEventListener('click', () => {
        deleteConfirmationModal.classList.remove('hidden');
        deleteConfirmationModal.classList.add('flex');
    });
    document.getElementById('cancel-delete-confirmation').addEventListener('click', () => {
        deleteConfirmationModal.classList.add('hidden');
        deleteConfirmationModal.classList.remove('flex');
    });
    document.getElementById('confirm-delete-schedule').addEventListener('click', () => deleteForm.submit());
</script>
@endpush