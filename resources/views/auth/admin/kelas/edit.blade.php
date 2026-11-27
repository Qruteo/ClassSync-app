@extends('layouts.admin')

@section('page-title', 'Edit Kelas')

@section('content')

<div class="max-w-2xl">

    <div class="mb-6">

        <h2 class="text-2xl font-bold text-slate-900">
            Edit Kelas
        </h2>

        <p class="text-slate-500 mt-1">
            Perbarui informasi kelas.
        </p>

    </div>


    @if ($errors->any())

        <div class="mb-6 rounded-lg border border-red-200 bg-red-50 p-4 text-red-700">

            <ul class="list-disc list-inside text-sm">

                @foreach ($errors->all() as $error)

                    <li>{{ $error }}</li>

                @endforeach

            </ul>

        </div>

    @endif


    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">

        <form id="edit-record-form" method="POST"
              action="{{ route('admin.kelas.update', $class) }}">

            @csrf
            @method('PUT')

            <div>

                <label for="name"
                       class="block text-sm font-medium text-slate-700 mb-2">

                    Nama Kelas

                </label>

                <input
                    type="text"
                    name="name"
                    id="name"
                    value="{{ old('name', $class->name) }}"
                    required
                    class="w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500">

            </div>


            <div class="flex justify-end gap-3 mt-6">

                <a href="{{ route('admin.kelas') }}"
                   class="px-5 py-2.5 rounded-lg border border-slate-300
                          bg-white text-slate-700 transition hover:bg-slate-50">

                    Batal

                </a>


                <button type="submit"
                        class="px-5 py-2.5 rounded-lg bg-blue-600
                               font-semibold text-white transition hover:bg-blue-700">

                    Update Kelas

                </button>

                <button type="button" id="open-delete-confirmation"
                        form="delete-class-form"
                        class="px-5 py-2.5 rounded-lg bg-red-600 font-semibold text-white transition hover:bg-red-700"
                        >
                    Hapus Kelas
                </button>

            </div>

        </form>

        <form id="delete-class-form" method="POST" action="{{ route('admin.kelas.destroy', $class) }}" class="hidden">
            @csrf
            @method('DELETE')
        </form>

    </div>

</div>

@endsection

<div id="record-confirmation-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4"><div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl"><h3 id="confirmation-title" class="text-lg font-bold"></h3><p id="confirmation-summary" class="mt-3 rounded-lg bg-slate-50 p-3 text-sm"></p><div class="mt-5 flex justify-end gap-3"><button type="button" id="cancel-confirmation" class="rounded-lg border px-4 py-2 text-sm">Periksa Lagi</button><button type="button" id="confirm-action" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white">Konfirmasi</button></div></div></div>
@push('scripts')
<script>
const editForm=document.getElementById('edit-record-form'),deleteForm=document.getElementById('delete-class-form'),modal=document.getElementById('record-confirmation-modal'),actionButton=document.getElementById('confirm-action');function openConfirmation(action){document.getElementById('confirmation-title').textContent=action==='delete'?'Konfirmasi Hapus Kelas':'Konfirmasi Perubahan Kelas';document.getElementById('confirmation-summary').textContent=`Kelas: ${editForm.elements.name?.value||'-'}`;actionButton.dataset.action=action;modal.classList.remove('hidden');modal.classList.add('flex')}editForm.addEventListener('submit',e=>{e.preventDefault();openConfirmation('edit')});document.getElementById('open-delete-confirmation').addEventListener('click',()=>openConfirmation('delete'));document.getElementById('cancel-confirmation').addEventListener('click',()=>{modal.classList.add('hidden');modal.classList.remove('flex')});actionButton.addEventListener('click',()=>{(actionButton.dataset.action==='delete'?deleteForm:editForm).submit()});
</script>
@endpush