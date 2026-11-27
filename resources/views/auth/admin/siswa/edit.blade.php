@extends('layouts.admin')

@section('page-title', 'Edit Siswa')

@section('content')

<div class="max-w-3xl mx-auto">

    <div class="mb-6">

        <h2 class="text-2xl font-bold text-slate-900">
            Edit Siswa
        </h2>

        <p class="text-slate-500 mt-1">
            Perbarui data siswa.
        </p>

    </div>


    @if($errors->any())

        <div class="mb-6 rounded-lg bg-red-50 border border-red-200
                    px-5 py-4 text-red-700">

            <ul class="list-disc ml-5">

                @foreach($errors->all() as $error)

                    <li>{{ $error }}</li>

                @endforeach

            </ul>

        </div>

    @endif


    @php
        $student = $student ?? $user;
    @endphp

    <form id="edit-record-form"
        action="{{ route('admin.siswa.update', $student->id) }}"
        method="POST"
        class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm"
    >

        @csrf

        @method('PUT')


        {{-- NAMA --}}
        <div class="mb-5">

            <label for="student-name" class="block text-sm font-medium text-slate-700 mb-2">
                Nama Siswa
            </label>

            <input
                type="text"
                id="student-name"
                name="name"
                value="{{ old('name', $student->name) }}"
                required
                class="w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500"
            >

        </div>


        {{-- NIS --}}
        <div class="mb-5">

            <label for="student-nis" class="block text-sm font-medium text-slate-700 mb-2">
                NIS
            </label>

            <input
                type="text"
                id="student-nis"
                name="nis"
                value="{{ old('nis', $student->nis ?? $user->nis ?? '') }}"
                class="w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500"
            >

        </div>


        {{-- EMAIL --}}
        <div class="mb-5">

            <label for="student-email" class="block text-sm font-medium text-slate-700 mb-2">
                Email
            </label>

            <input
                type="email"
                id="student-email"
                name="email"
                value="{{ old('email', $student->email ?? $user->email ?? '') }}"
                required
                class="w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500"
            >

        </div>


        {{-- KELAS --}}
        <div class="mb-5">

            <label for="student-class" class="block text-sm font-medium text-slate-700 mb-2">
                Kelas
            </label>

            @php
                $currentClassId = ($student->classes ?? $user->classes ?? collect())->first()?->id;
            @endphp

            <select
                id="student-class"
                name="class_id"
                class="w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500"
            >

                <option value="">
                    -- Pilih Kelas --
                </option>

                @foreach($classes as $class)

                    <option
                        value="{{ $class->id }}"
                        {{ old('class_id', $currentClassId) == $class->id ? 'selected' : '' }}
                    >

                        {{ $class->name }}

                        @if($class->room)
                            - {{ $class->room }}
                        @endif

                    </option>

                @endforeach

            </select>

        </div>


        {{-- PASSWORD --}}
        <div class="mb-2">

            <label for="student-password" class="block text-sm font-medium text-slate-700 mb-2">
                Password Baru
            </label>

            <input
                type="password"
                id="student-password"
                name="password"
                class="w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500"
                placeholder="Kosongkan jika tidak ingin mengubah"
            >

        </div>


        <p class="text-sm text-slate-500 mb-5">
            Kosongkan password jika password lama tetap digunakan.
        </p>


        {{-- CONFIRM PASSWORD --}}
        <div class="mb-6">

            <label for="student-password-confirmation" class="block text-sm font-medium text-slate-700 mb-2">
                Konfirmasi Password Baru
            </label>

            <input
                type="password"
                id="student-password-confirmation"
                name="password_confirmation"
                class="w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500"
                placeholder="Ulangi password baru"
            >

        </div>


        {{-- BUTTON --}}
        <div class="flex items-center justify-end gap-3">

            <a
                href="{{ route('admin.siswa') }}"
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
                Update Siswa
            </button>

            <button
                type="button" id="open-delete-confirmation"
                form="delete-student-form"
                class="px-5 py-2.5 rounded-lg bg-red-600 text-white font-semibold hover:bg-red-700 transition"
            >
                Hapus Siswa
            </button>

        </div>

    </form>

    <form id="delete-student-form" method="POST" action="{{ route('admin.siswa.destroy', $student->id) }}" class="hidden">
        @csrf
        @method('DELETE')
    </form>

</div>

@endsection

<div id="record-confirmation-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4"><div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl"><h3 id="confirmation-title" class="text-lg font-bold"></h3><div id="confirmation-summary" class="mt-3 rounded-lg bg-slate-50 p-3 text-sm"></div><div class="mt-5 flex justify-end gap-3"><button type="button" id="cancel-confirmation" class="rounded-lg border px-4 py-2 text-sm">Periksa Lagi</button><button type="button" id="confirm-action" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white">Konfirmasi</button></div></div></div>
@push('scripts')
<script>
const editForm=document.getElementById('edit-record-form'),deleteForm=document.getElementById('delete-student-form'),modal=document.getElementById('record-confirmation-modal'),summary=document.getElementById('confirmation-summary'),actionButton=document.getElementById('confirm-action');function openConfirmation(action){document.getElementById('confirmation-title').textContent=action==='delete'?'Konfirmasi Hapus Siswa':'Konfirmasi Perubahan Siswa';summary.replaceChildren();[['Nama',editForm.elements.name?.value],['NIS',editForm.elements.nis?.value],['Email',editForm.elements.email?.value]].forEach(([label,value])=>{const row=document.createElement('p'),strong=document.createElement('strong');strong.textContent=`${label}: `;row.appendChild(strong);row.appendChild(document.createTextNode(value||'-'));summary.appendChild(row)});actionButton.dataset.action=action;modal.classList.remove('hidden');modal.classList.add('flex')}editForm.addEventListener('submit',e=>{e.preventDefault();openConfirmation('edit')});document.getElementById('open-delete-confirmation').addEventListener('click',()=>openConfirmation('delete'));document.getElementById('cancel-confirmation').addEventListener('click',()=>{modal.classList.add('hidden');modal.classList.remove('flex')});actionButton.addEventListener('click',()=>{(actionButton.dataset.action==='delete'?deleteForm:editForm).submit()});
</script>
@endpush