@extends('layouts.admin')

@section('page-title', 'Edit Guru')

@section('content')

<div class="max-w-3xl mx-auto">

    <div class="mb-6">

        <h2 class="text-2xl font-bold text-slate-900">
            Edit Guru
        </h2>

        <p class="text-slate-500 mt-1">
            Perbarui informasi guru.
        </p>

    </div>


    @if($errors->any())

        <div class="mb-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-red-700">

            <ul class="list-disc list-inside text-sm">

                @foreach($errors->all() as $error)

                    <li>{{ $error }}</li>

                @endforeach

            </ul>

        </div>

    @endif


    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">

        @php
            $teacherUser = isset($teacher->user) ? $teacher->user : $teacher;
            $teacherTargetId = $teacher->id;
            $existingPairs = $codeSubjects->map(fn ($pair) => ['code' => $pair->code, 'subject_id' => $pair->subject_id])->all();
            if (empty($existingPairs) && $teacherRecord?->teacher_code) {
                $existingPairs = collect(preg_split('/[\s,\/]+/', $teacherRecord->teacher_code, -1, PREG_SPLIT_NO_EMPTY))
                    ->map(fn ($code) => ['code' => $code, 'subject_id' => $teacherRecord->subject_id])
                    ->all();
            }
            $formPairs = old('code_subjects', $existingPairs ?: [['code' => '', 'subject_id' => '']]);
        @endphp

        <form id="edit-record-form"
            method="POST"
            action="{{ route('admin.guru.update', $teacherTargetId) }}"
        >

            @csrf
            @method('PUT')


            {{-- NAMA --}}
            <div class="mb-5">

                <label for="teacher-name" class="block text-sm font-medium text-slate-700 mb-2">
                    Nama Guru
                </label>

                <input
                    type="text"
                    id="teacher-name"
                    name="name"
                    value="{{ old('name', $teacherUser->name ?? '') }}"
                    required
                    class="w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500"
                >

            </div>


            <div class="mb-5">
                <div class="flex items-center justify-between mb-2">
                    <span class="block text-sm font-medium text-slate-700">Kode Guru dan Mata Pelajaran</span>
                    <button type="button" id="add-code-subject" class="text-sm font-semibold text-blue-600">+ Tambah pasangan</button>
                </div>
                <p class="text-xs text-gray-500 mb-3">Setiap kode dipasangkan dengan tepat satu mata pelajaran. Satu mata pelajaran dapat dimiliki guru lain.</p>
                <div id="code-subject-list" class="space-y-3">
                    @foreach($formPairs as $index => $pair)
                        <div class="code-subject-row grid grid-cols-1 sm:grid-cols-[1fr_1fr_auto] gap-2">
                            <div>
                                <label for="teacher-code-{{ $index }}" class="mb-1 block text-xs font-medium text-slate-600">Kode Guru</label>
                                <input type="text" id="teacher-code-{{ $index }}" name="code_subjects[{{ $index }}][code]" value="{{ $pair['code'] ?? '' }}" required maxlength="50" placeholder="Kode, mis. AD" class="w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                            </div>
                            <div>
                                <label for="teacher-subject-{{ $index }}" class="mb-1 block text-xs font-medium text-slate-600">Mata Pelajaran</label>
                                <select id="teacher-subject-{{ $index }}" name="code_subjects[{{ $index }}][subject_id]" required class="w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                                <option value="">Pilih mata pelajaran</option>
                                @foreach($subjects as $subject)
                                    <option value="{{ $subject->id }}" @selected((string) ($pair['subject_id'] ?? '') === (string) $subject->id)>{{ $subject->name }}</option>
                                @endforeach
                                </select>
                            </div>
                            <button type="button" class="remove-code-subject self-end rounded-lg px-3 py-2 text-sm font-semibold text-red-600 hover:bg-red-50" aria-label="Hapus pasangan">Hapus</button>
                        </div>
                    @endforeach
                </div>
            </div>


            {{-- EMAIL --}}
            <div class="mb-5">

                <label for="teacher-email" class="block text-sm font-medium text-slate-700 mb-2">
                    Email
                </label>

                <input
                    type="email"
                    id="teacher-email"
                    name="email"
                    value="{{ old('email', $teacherUser->email ?? '') }}"
                    required
                    class="w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500"
                >

            </div>



            {{-- PASSWORD --}}
            <div class="mb-5">

                <label for="teacher-password" class="block text-sm font-medium text-slate-700 mb-2">
                    Password Baru
                </label>

                <input
                    type="password"
                    id="teacher-password"
                    name="password"
                    class="w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500"
                    placeholder="Kosongkan jika tidak ingin mengganti"
                >

                <p class="text-xs text-slate-500 mt-1">
                    Kosongkan jika password lama tetap digunakan.
                </p>

            </div>


            {{-- CONFIRM PASSWORD --}}
            <div class="mb-6">

                <label for="teacher-password-confirmation" class="block text-sm font-medium text-slate-700 mb-2">
                    Konfirmasi Password Baru
                </label>

                <input
                    type="password"
                    id="teacher-password-confirmation"
                    name="password_confirmation"
                    class="w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500"
                    placeholder="Ulangi password baru"
                >

            </div>


            {{-- BUTTON --}}
            <div class="flex items-center justify-end gap-3">

                <a
                    href="{{ route('admin.guru') }}"
                    class="px-5 py-2.5 rounded-lg
                           border border-slate-300 bg-white text-slate-700
                           hover:bg-slate-50 transition"
                >
                    Batal
                </a>

                <button
                    type="submit"
                    class="px-5 py-2.5 rounded-lg
                           bg-blue-600 text-white font-semibold
                           hover:bg-blue-700 transition"
                >
                    Simpan Perubahan
                </button>

                <button
                    type="button" id="open-delete-confirmation"
                    form="delete-teacher-form"
                    class="px-5 py-2.5 rounded-lg bg-red-600 text-white font-semibold hover:bg-red-700 transition"
                >
                    Hapus Guru
                </button>

            </div>

            <div id="record-confirmation-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4"><div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl"><h3 id="confirmation-title" class="text-lg font-bold"></h3><div id="confirmation-summary" class="mt-3 rounded-lg bg-slate-50 p-3 text-sm"></div><div class="mt-5 flex justify-end gap-3"><button type="button" id="cancel-confirmation" class="rounded-lg border px-4 py-2 text-sm">Periksa Lagi</button><button type="button" id="confirm-action" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white">Konfirmasi</button></div></div></div>
            @push('scripts')
            <script>
            const editForm=document.getElementById('edit-record-form'),deleteForm=document.getElementById('delete-teacher-form'),modal=document.getElementById('record-confirmation-modal'),actionButton=document.getElementById('confirm-action');function openConfirmation(action){document.getElementById('confirmation-title').textContent=action==='delete'?'Konfirmasi Hapus Guru':'Konfirmasi Perubahan Guru';document.getElementById('confirmation-summary').innerHTML=`<p><strong>Nama:</strong> ${editForm.elements.name?.value||'-'}</p><p><strong>Email:</strong> ${editForm.elements.email?.value||'-'}</p>`;actionButton.dataset.action=action;modal.classList.remove('hidden');modal.classList.add('flex')}editForm.addEventListener('submit',e=>{e.preventDefault();openConfirmation('edit')});document.getElementById('open-delete-confirmation').addEventListener('click',()=>openConfirmation('delete'));document.getElementById('cancel-confirmation').addEventListener('click',()=>{modal.classList.add('hidden');modal.classList.remove('flex')});actionButton.addEventListener('click',()=>{(actionButton.dataset.action==='delete'?deleteForm:editForm).submit()});
            </script>
            @endpush

        </form>

        <form id="delete-teacher-form" method="POST" action="{{ route('admin.guru.destroy', $teacherTargetId) }}" class="hidden">
            @csrf
            @method('DELETE')
        </form>

    </div>

</div>

@endsection

@push('scripts')
<script>
    const pairList = document.getElementById('code-subject-list');
    let pairIndex = {{ $formPairs ? max(array_keys($formPairs)) + 1 : 0 }};
    document.getElementById('add-code-subject').addEventListener('click', () => {
        const row = pairList.querySelector('.code-subject-row').cloneNode(true);
        row.querySelectorAll('input, select').forEach(field => {
            field.name = field.name.replace(/\[\d+\]/, `[${pairIndex}]`);
            const previousId = field.id;
            field.id = field.id.replace(/\d+$/, pairIndex);
            row.querySelector(`label[for="${previousId}"]`).htmlFor = field.id;
            field.value = '';
        });
        pairIndex++;
        pairList.appendChild(row);
    });
    pairList.addEventListener('click', event => {
        if (event.target.matches('.remove-code-subject') && pairList.querySelectorAll('.code-subject-row').length > 1) {
            event.target.closest('.code-subject-row').remove();
        }
    });
</script>
@endpush