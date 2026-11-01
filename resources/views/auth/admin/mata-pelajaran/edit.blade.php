@extends('layouts.admin')

@section('page-title', 'Edit Mata Pelajaran')

@section('content')

<div>

    <div class="mb-6">

        <h2 class="text-2xl font-bold text-gray-900">
            Edit Mata Pelajaran
        </h2>

        <p class="text-gray-500 mt-1">
            Perbarui data mata pelajaran.
        </p>

    </div>


    <div class="bg-white rounded-xl shadow-sm
                border border-gray-100 p-6">

        <form id="edit-record-form" method="POST"
              action="{{ route('admin.mata-pelajaran.update', $subject) }}">

            @csrf
            @method('PUT')

            <div class="mb-6">

                <label for="name"
                       class="block text-sm font-medium text-gray-700 mb-2">

                    Nama Mata Pelajaran

                </label>

                <input
                    type="text"
                    id="name"
                    name="name"
                    value="{{ old('name', $subject->name) }}"
                    required
                    maxlength="255"
                    class="w-full border border-gray-300 rounded-lg
                           px-4 py-2.5 focus:ring-2
                           focus:ring-blue-500 focus:border-blue-500">

                @error('name')

                    <p class="text-red-600 text-sm mt-2">
                        {{ $message }}
                    </p>

                @enderror

            </div>

            <div class="mb-6">
                <label for="code" class="block text-sm font-medium text-gray-700 mb-2">
                    Kode Mata Pelajaran
                </label>

                <input
                    type="text"
                    id="code"
                    name="code"
                    value="{{ old('code', $subject->code) }}"
                    required
                    maxlength="50"
                    pattern="[A-Za-z0-9_-]+"
                    placeholder="Contoh: MTK"
                    class="w-full border border-gray-300 rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-blue-500 focus:border-blue-500">

                <p class="text-xs text-gray-500 mt-1">Gunakan huruf, angka, tanda hubung, atau garis bawah. Kode harus unik.</p>

                @error('code')
                    <p class="text-red-600 text-sm mt-2">{{ $message }}</p>
                @enderror
            </div>


            <div class="flex items-center gap-3">

                <a href="{{ route('admin.mata-pelajaran') }}"
                   class="px-5 py-2.5 rounded-lg
                          border border-gray-300
                          text-gray-700 hover:bg-gray-50">

                    Batal

                </a>

                <button type="submit"
                        class="bg-blue-600 hover:bg-blue-700
                               text-white px-5 py-2.5 rounded-lg">

                    Simpan Perubahan

                </button>

                <button type="button" id="open-delete-confirmation"
                        form="delete-subject-form"
                        class="bg-red-600 hover:bg-red-700 text-white px-5 py-2.5 rounded-lg"
                        >
                    Hapus Mata Pelajaran
                </button>

            </div>

        </form>

        <form id="delete-subject-form" method="POST" action="{{ route('admin.mata-pelajaran.destroy', $subject) }}" class="hidden">
            @csrf
            @method('DELETE')
        </form>

    </div>

</div>

@endsection

<div id="record-confirmation-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4"><div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl"><h3 id="confirmation-title" class="text-lg font-bold"></h3><div id="confirmation-summary" class="mt-3 rounded-lg bg-slate-50 p-3 text-sm"></div><div class="mt-5 flex justify-end gap-3"><button type="button" id="cancel-confirmation" class="rounded-lg border px-4 py-2 text-sm">Periksa Lagi</button><button type="button" id="confirm-action" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white">Konfirmasi</button></div></div></div>
@push('scripts')
<script>
const editForm=document.getElementById('edit-record-form'),deleteForm=document.getElementById('delete-subject-form'),modal=document.getElementById('record-confirmation-modal'),actionButton=document.getElementById('confirm-action');function openConfirmation(action){document.getElementById('confirmation-title').textContent=action==='delete'?'Konfirmasi Hapus Mata Pelajaran':'Konfirmasi Perubahan Mata Pelajaran';document.getElementById('confirmation-summary').innerHTML=`<p><strong>Nama:</strong> ${editForm.elements.name?.value||'-'}</p><p><strong>Kode:</strong> ${editForm.elements.code?.value||'-'}</p>`;actionButton.dataset.action=action;modal.classList.remove('hidden');modal.classList.add('flex')}editForm.addEventListener('submit',e=>{e.preventDefault();openConfirmation('edit')});document.getElementById('open-delete-confirmation').addEventListener('click',()=>openConfirmation('delete'));document.getElementById('cancel-confirmation').addEventListener('click',()=>{modal.classList.add('hidden');modal.classList.remove('flex')});actionButton.addEventListener('click',()=>{(actionButton.dataset.action==='delete'?deleteForm:editForm).submit()});
</script>
@endpush