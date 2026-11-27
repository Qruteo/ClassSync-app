@extends('layouts.admin')

@section('page-title', 'Tambah Guru')

@section('content')

<div class="max-w-3xl mx-auto">

    <div class="mb-6">

        <h2 class="text-2xl font-bold text-slate-900">
            Tambah Guru
        </h2>

        <p class="text-slate-500 mt-1">
            Tambahkan akun guru baru ke ClassSync.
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

        <form
            method="POST"
            action="{{ route('admin.guru.store') }}"
        >

            @csrf


            {{-- NAMA --}}
            <div class="mb-5">

                <label for="teacher-name" class="block text-sm font-medium text-slate-700 mb-2">
                    Nama Guru
                </label>

                <input
                    type="text"
                    id="teacher-name"
                    name="name"
                    value="{{ old('name') }}"
                    required
                    class="w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500"
                    placeholder="Contoh: Budi Santoso"
                >

            </div>


            <div class="mb-5">
                <div class="flex items-center justify-between mb-2">
                    <span class="block text-sm font-medium text-slate-700">Kode Guru dan Mata Pelajaran</span>
                    <button type="button" id="add-code-subject" class="text-sm font-semibold text-blue-600">+ Tambah pasangan</button>
                </div>
                <p class="text-xs text-gray-500 mb-3">Setiap kode dipasangkan dengan tepat satu mata pelajaran. Satu mata pelajaran dapat dimiliki guru lain.</p>
                <div id="code-subject-list" class="space-y-3">
                    @foreach(old('code_subjects', [['code' => '', 'subject_id' => '']]) as $index => $pair)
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
                    value="{{ old('email') }}"
                    required
                    class="w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500"
                    placeholder="guru@example.com"
                >

            </div>


            {{-- PASSWORD --}}
            <div class="mb-5">

                <label for="teacher-password" class="block text-sm font-medium text-slate-700 mb-2">
                    Password
                </label>

                <input
                    type="password"
                    id="teacher-password"
                    name="password"
                    required
                    class="w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500"
                    placeholder="Minimal 8 karakter"
                >

            </div>


            {{-- CONFIRM PASSWORD --}}
            <div class="mb-6">

                <label for="teacher-password-confirmation" class="block text-sm font-medium text-slate-700 mb-2">
                    Konfirmasi Password
                </label>

                <input
                    type="password"
                    id="teacher-password-confirmation"
                    name="password_confirmation"
                    required
                    class="w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500"
                    placeholder="Ulangi password"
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
                    Simpan Guru
                </button>

            </div>

        </form>

    </div>

</div>

@endsection

@push('scripts')
<script>
    const pairList = document.getElementById('code-subject-list');
    let pairIndex = {{ old('code_subjects') ? max(array_keys(old('code_subjects'))) + 1 : 0 }};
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