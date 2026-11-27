@extends('layouts.admin')

@section('page-title', 'Tambah Jadwal')

@section('content')

<div class="max-w-3xl">

    <div class="mb-6">

        <h2 class="text-2xl font-bold text-slate-900">
            Tambah Jadwal
        </h2>

        <p class="text-slate-500 mt-1">
            Tambahkan jadwal pelajaran baru.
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

        <form method="POST"
              action="{{ route('admin.jadwal.store') }}">

            @csrf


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
                    <input type="hidden" name="teacher_id" id="teacher-id" value="{{ old('teacher_id') }}">
                    <input type="hidden" name="subject_id" id="subject-id" value="{{ old('subject_id') }}">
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
                    <input type="hidden" name="class_id" id="class-id" value="{{ old('class_id') }}">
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

                        <option value="">
                            -- Pilih Hari --
                        </option>

                        @foreach($days as $day)

                            <option value="{{ $day }}"
                                {{ old('day') == $day ? 'selected' : '' }}>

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
                               value="{{ old('start_time') }}"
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
                               value="{{ old('end_time') }}"
                               required
                               class="w-full rounded-lg border-slate-300 px-4 py-2.5 text-sm focus:border-blue-500 focus:ring-blue-500">

                    </div>

                </div>


                <div class="flex items-center gap-3 pt-4">

                    <button type="submit"
                            class="rounded-lg bg-blue-600 px-5 py-2.5 font-semibold
                                   text-white transition hover:bg-blue-700">

                        Simpan Jadwal

                    </button>

                    <a href="{{ route('admin.jadwal') }}"
                       class="rounded-lg border border-slate-300 bg-white px-5 py-2.5
                              font-semibold text-slate-700 transition hover:bg-slate-50">

                        Batal

                    </a>

                </div>

            </div>

        </form>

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
</script>
@endpush