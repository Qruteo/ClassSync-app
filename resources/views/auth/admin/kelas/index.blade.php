@extends('layouts.admin')

@section('page-title', 'Data Kelas')

@section('content')

<div class="max-w-7xl mx-auto">

    {{-- HEADER --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">

        <div>
            <h2 class="text-2xl font-bold text-gray-900">
                Data Kelas
            </h2>

            <p class="text-gray-500 mt-1">
                Kelola kelas, siswa, dan QR Code kelas.
            </p>
        </div>

        <div class="flex flex-wrap items-center justify-start sm:justify-end gap-2">
            <a href="{{ route('admin.import.index', ['type' => 'kelas']) }}"
               class="bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2.5 rounded-lg font-medium whitespace-nowrap flex items-center gap-2 transition text-sm">
                <span>📤</span> Import Excel
            </a>

            <a href="{{ route('admin.kelas.create') }}"
               class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2.5 rounded-lg font-medium whitespace-nowrap transition text-sm">
                + Tambah Kelas
            </a>

            <button type="submit" form="bulk-delete-form" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2.5 rounded-lg font-medium whitespace-nowrap transition text-sm" onclick="return submitBulkDelete('kelas')">
                🗑️ Hapus Terpilih
            </button>
        </div>

    </div>

    <form method="GET" action="{{ route('admin.kelas') }}" class="mb-6 flex flex-col sm:flex-row gap-3">
        <label for="class-search" class="sr-only">Cari kelas</label>
        <input id="class-search" type="search" name="search" value="{{ $search }}"
               placeholder="Cari nama kelas, ruangan, atau QR token..."
               class="w-full sm:max-w-md rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
        <button type="submit"
                class="rounded-lg bg-gray-800 px-5 py-2.5 text-sm font-medium text-white transition hover:bg-gray-900">
            🔍 Cari
        </button>
        @if($search !== '')
            <a href="{{ route('admin.kelas') }}"
               class="rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-center text-sm font-medium text-gray-700 transition hover:bg-gray-50">
                Reset
            </a>
        @endif
    </form>


    {{-- SUCCESS --}}
    @if(session('success'))

        <div class="mb-6 bg-green-50 border border-green-200
                    text-green-700 px-4 py-3 rounded-lg">

            {{ session('success') }}

        </div>

    @endif


    {{-- ERROR --}}
    @if(session('error'))

        <div class="mb-6 bg-red-50 border border-red-200
                    text-red-700 px-4 py-3 rounded-lg">

            {{ session('error') }}

        </div>

    @endif


    {{-- VALIDATION ERROR --}}
    @if($errors->any())

        <div class="mb-6 bg-red-50 border border-red-200
                    text-red-700 px-4 py-3 rounded-lg">

            <ul class="list-disc ml-5">

                @foreach($errors->all() as $error)

                    <li>{{ $error }}</li>

                @endforeach

            </ul>

        </div>

    @endif


    {{-- TABLE --}}
    <div class="bg-white rounded-xl shadow-sm
                border border-gray-100 overflow-hidden">

        <div class="overflow-x-auto">

            <table class="w-full">

                <thead class="bg-gray-50">

                    <tr>

                        <th class="text-center px-4 py-4 text-sm"><input type="checkbox" id="select-all" onchange="toggleAll(this)" aria-label="Pilih semua kelas"></th>
                        <th class="text-center px-6 py-4 text-sm">
                            No
                        </th>

                        <th class="text-left px-6 py-4 text-sm">
                            Kelas
                        </th>

                        <th class="text-left px-6 py-4 text-sm">
                            Ruangan
                        </th>

                        <th class="text-left px-6 py-4 text-sm">
                            Jumlah Siswa
                        </th>

                        <th class="text-left px-6 py-4 text-sm">
                            QR Token
                        </th>

                        <th class="text-left px-6 py-4 text-sm">
                            Aksi
                        </th>

                    </tr>

                </thead>


                <tbody class="divide-y">

                    @forelse($classes as $index => $class)

                        <tr class="hover:bg-gray-50">

                            <td class="px-4 py-4 text-center align-middle"><input type="checkbox" class="row-checkbox" value="{{ $class->id }}" aria-label="Pilih {{ $class->name }}"></td>

                            <td class="px-6 py-4">
                                {{ $index + 1 }}
                            </td>


                            <td class="px-6 py-4">

                                <div class="font-semibold text-gray-900">
                                    {{ $class->name }}
                                </div>

                            </td>


                            <td class="px-6 py-4 text-gray-600">

                                {{ $class->room ?? '-' }}

                            </td>


                            <td class="px-6 py-4">

                                <span
                                    class="px-3 py-1 rounded-full
                                           bg-blue-50 text-blue-700
                                           text-sm font-semibold
                                           whitespace-nowrap"
                                >

                                    {{ $class->students_count }} siswa

                                </span>

                            </td>


                            <td class="px-6 py-4">
                                <div class="flex items-center gap-2">
                                    <code class="text-xs bg-gray-100 px-2 py-1 rounded font-mono font-bold text-gray-800">
                                        {{ $class->qr_token }}
                                    </code>
                                    <a
                                        href="https://api.qrserver.com/v1/create-qr-code/?size=300x300&margin=25&data={{ urlencode($class->qr_token) }}"
                                        target="_blank"
                                        title="Buka QR Code Image"
                                        class="px-2 py-1 text-xs bg-emerald-100 text-emerald-700 font-semibold rounded hover:bg-emerald-200 transition"
                                    >
                                        📷 QR Code
                                    </a>
                                </div>
                            </td>


                            <td class="px-6 py-4 align-middle">

                                <div class="flex items-center justify-center gap-2">

                                    <a
                                        href="{{ route('admin.kelas.students', $class) }}"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5
                                               bg-purple-600 hover:bg-purple-700
                                               text-white rounded-lg text-xs font-semibold
                                               shadow-xs transition"
                                    >
                                        👥 Siswa
                                    </a>


                                    <a
                                        href="{{ route('admin.kelas.edit', $class) }}"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5
                                               bg-blue-600 hover:bg-blue-700
                                               text-white rounded-lg text-xs font-semibold
                                               shadow-xs transition"
                                    >
                                        ✏️ Edit
                                    </a>


                                    <form
                                        method="POST"
                                        action="{{ route('admin.kelas.destroy', $class) }}"
                                        data-delete-summary="Kelas: {{ $class->name }} | Ruangan: {{ $class->room ?? '-' }}"
                                        class="contents"
                                    >

                                        @csrf
                                        @method('DELETE')

                                        <button
                                            type="button" data-confirm-delete
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5
                                                   bg-red-600 hover:bg-red-700
                                                   text-white rounded-lg text-xs font-semibold
                                                   shadow-xs transition"
                                        >
                                            🗑️ Hapus
                                        </button>

                                    </form>

                                </div>

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td
                                colspan="7"
                                class="text-center
                                       py-12
                                       text-gray-500"
                            >

                                Belum ada data kelas.

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </div>

</div>

@endsection

<div id="delete-confirmation-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4">
    <div class="w-full max-w-md rounded-2xl bg-white shadow-2xl p-6">
        <h3 class="text-lg font-bold text-slate-900">Konfirmasi Hapus</h3><p class="mt-2 text-sm text-slate-600">Data berikut akan dihapus:</p>
        <p id="delete-summary" class="mt-3 rounded-lg bg-slate-50 p-3 text-sm text-slate-800"></p>
        <div class="mt-5 flex justify-end gap-3"><button type="button" data-cancel-delete class="rounded-lg border px-4 py-2 text-sm">Batal</button><button type="button" data-submit-delete class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white">Ya, Hapus</button></div>
    </div>
</div>

<div id="bulk-delete-confirmation-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4">
    <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
        <h3 class="text-lg font-bold text-slate-900">Konfirmasi Hapus Terpilih</h3>
        <p class="mt-2 text-sm text-slate-600">Sebanyak <strong id="bulk-delete-count">0</strong> kelas akan dihapus.</p>
        <div class="mt-5 flex justify-end gap-3"><button type="button" id="cancel-bulk-delete" class="rounded-lg border px-4 py-2 text-sm">Batal</button><button type="button" id="confirm-bulk-delete" class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white">Ya, Hapus</button></div>
    </div>
</div>

<form id="bulk-delete-form" method="POST" action="{{ route('admin.kelas.bulk-destroy') }}" class="hidden">
    @csrf
    <div id="bulk-delete-inputs"></div>
</form>

@push('scripts')
<script>
    function toggleAll(source) { document.querySelectorAll('.row-checkbox').forEach(checkbox => { checkbox.checked = source.checked; }); }
    function submitBulkDelete(label) { const selected = [...document.querySelectorAll('.row-checkbox:checked')]; if (!selected.length) { alert('Pilih minimal satu data.'); return false; } document.getElementById('bulk-delete-inputs').innerHTML = selected.map(item => `<input type="hidden" name="selected_ids[]" value="${item.value}">`).join(''); document.getElementById('bulk-delete-count').textContent = selected.length; const modal = document.getElementById('bulk-delete-confirmation-modal'); modal.classList.remove('hidden'); modal.classList.add('flex'); return false; }
    document.getElementById('cancel-bulk-delete').addEventListener('click', () => { const modal = document.getElementById('bulk-delete-confirmation-modal'); modal.classList.add('hidden'); modal.classList.remove('flex'); });
    document.getElementById('confirm-bulk-delete').addEventListener('click', () => document.getElementById('bulk-delete-form').submit());
    let deleteForm;
    document.querySelectorAll('[data-confirm-delete]').forEach(button => button.addEventListener('click', () => { deleteForm = button.closest('form'); document.getElementById('delete-summary').textContent = deleteForm.dataset.deleteSummary; const modal = document.getElementById('delete-confirmation-modal'); modal.classList.remove('hidden'); modal.classList.add('flex'); }));
    document.querySelector('[data-cancel-delete]').addEventListener('click', () => { const modal = document.getElementById('delete-confirmation-modal'); modal.classList.add('hidden'); modal.classList.remove('flex'); });
    document.querySelector('[data-submit-delete]').addEventListener('click', () => deleteForm.submit());
</script>
@endpush