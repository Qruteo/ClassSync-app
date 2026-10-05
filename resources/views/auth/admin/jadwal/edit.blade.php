@extends('layouts.admin')

@section('page-title', 'Edit Jadwal')

@section('content')

<div class="max-w-3xl">

    <div class="mb-6">

        <h2 class="text-2xl font-bold text-gray-900">
            Edit Jadwal
        </h2>

        <p class="text-gray-500 mt-1">
            Perbarui data jadwal pelajaran.
        </p>

    </div>


    @if($errors->any())

        <div class="mb-6 bg-red-50 border border-red-200
                    text-red-700 px-4 py-3 rounded-lg">

            <ul class="list-disc list-inside">

                @foreach($errors->all() as $error)

                    <li>{{ $error }}</li>

                @endforeach

            </ul>

        </div>

    @endif


    <div class="bg-white rounded-xl shadow-sm
                border border-gray-100 p-6">

        <form method="POST"
              action="{{ route('admin.jadwal.update', $schedule) }}">

            @csrf

            @method('PUT')


            <div class="space-y-5">


                <div>

                    <label class="block text-sm font-medium
                                  text-gray-700 mb-2">

                        Guru

                    </label>

                    <input type="text"
                           id="teacher-search"
                           list="teacher-options"
                           placeholder="Ketik nama guru untuk mencari..."
                           autocomplete="off"
                           required
                           class="w-full border border-gray-300 rounded-lg px-4 py-2.5">
                    <input type="hidden" name="teacher_id" id="teacher-id" value="{{ old('teacher_id', $schedule->teacher_id) }}">
                    <input type="hidden" name="subject_id" id="subject-id" value="{{ old('subject_id', $schedule->subject_id) }}">
                    <datalist id="teacher-options">
                        @foreach($teacherOptions as $option)
                            <option value="{{ $option['teacher_name'] }} — {{ $option['code'] }} — {{ $option['subject_name'] }}" data-id="{{ $option['teacher_id'] }}" data-subject-id="{{ $option['subject_id'] }}" data-subject="{{ $option['subject_name'] }}"></option>
                        @endforeach
                    </datalist>

                </div>


                <div>

                    <label class="block text-sm font-medium
                                  text-gray-700 mb-2">

                        Kelas

                    </label>

                    <input type="text"
                           id="class-search"
                           list="class-options"
                           placeholder="Ketik nama kelas untuk mencari..."
                           autocomplete="off"
                           required
                           class="w-full border border-gray-300 rounded-lg px-4 py-2.5">
                    <input type="hidden" name="class_id" id="class-id" value="{{ old('class_id', $schedule->class_id) }}">
                    <datalist id="class-options">
                        @foreach($classes as $class)
                            <option value="{{ $class->name }}{{ $class->room ? ' — '.$class->room : '' }} [ID: {{ $class->id }}]" data-id="{{ $class->id }}"></option>
                        @endforeach
                    </datalist>

                </div>


                <div class="rounded-lg bg-slate-50 border border-slate-200 px-4 py-3">
                    <p class="text-sm font-medium text-gray-700">Mata Pelajaran</p>
                    <p id="teacher-subject" class="text-sm text-slate-600 mt-1">Otomatis mengikuti guru yang dipilih (Umum jika belum diatur).</p>
                </div>


                <div>

                    <label class="block text-sm font-medium
                                  text-gray-700 mb-2">

                        Hari

                    </label>

                    <select name="day"
                            required
                            class="w-full border border-gray-300
                                   rounded-lg px-4 py-2.5">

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

                        <label class="block text-sm font-medium
                                      text-gray-700 mb-2">

                            Jam Mulai

                        </label>

                        <input type="time"
                               name="start_time"
                               value="{{ old('start_time', \Carbon\Carbon::parse($schedule->start_time)->format('H:i')) }}"
                               required
                               class="w-full border border-gray-300
                                      rounded-lg px-4 py-2.5">

                    </div>


                    <div>

                        <label class="block text-sm font-medium
                                      text-gray-700 mb-2">

                            Jam Selesai

                        </label>

                        <input type="time"
                               name="end_time"
                               value="{{ old('end_time', \Carbon\Carbon::parse($schedule->end_time)->format('H:i')) }}"
                               required
                               class="w-full border border-gray-300
                                      rounded-lg px-4 py-2.5">

                    </div>

                </div>


                <div class="flex items-center gap-3 pt-4">

                    <button type="submit"
                            class="bg-blue-600 hover:bg-blue-700
                                   text-white px-5 py-2.5 rounded-lg">

                        Simpan Perubahan

                    </button>


                    <a href="{{ route('admin.jadwal') }}"
                       class="bg-gray-100 hover:bg-gray-200
                              text-gray-700 px-5 py-2.5 rounded-lg">

                        Batal

                    </a>

                    <button type="submit"
                            form="delete-schedule-form"
                            class="bg-red-600 hover:bg-red-700 text-white px-5 py-2.5 rounded-lg"
                            onclick="return confirm('Hapus jadwal ini? Sesi terkait dapat ikut terdampak.')">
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