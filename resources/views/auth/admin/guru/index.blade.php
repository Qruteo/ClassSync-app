@extends('layouts.admin')

@section('page-title', 'Data Guru')

@section('content')

<div>

    <div class="flex justify-between items-center mb-6">

        <div>

            <h2 class="text-2xl font-bold text-gray-900">
                Data Guru
            </h2>

            <p class="text-gray-500 mt-1">
                Kelola data guru ClassSync.
            </p>

        </div>

        <div class="flex items-center gap-3">
            <a href="{{ route('admin.import.index', ['type' => 'guru']) }}"
               class="bg-emerald-600 hover:bg-emerald-700
                      text-white px-4 py-2.5 rounded-lg font-medium
                      flex items-center gap-2 transition text-sm">
                <span>📤</span> Import Excel
            </a>

            <a href="{{ route('admin.guru.create') }}"
               class="bg-blue-600 hover:bg-blue-700
                      text-white px-5 py-2.5 rounded-lg font-medium transition text-sm">
                + Tambah Guru
            </a>

            <button type="submit" form="bulk-delete-form" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2.5 rounded-lg font-medium transition text-sm" onclick="return submitBulkDelete('guru')">
                🗑️ Hapus Terpilih
            </button>
        </div>

    </div>

    <form method="GET" action="{{ route('admin.guru') }}" class="mb-6 flex flex-col sm:flex-row gap-3">
        <label for="teacher-search" class="sr-only">Cari guru</label>
        <input id="teacher-search" type="search" name="search" value="{{ $search }}"
               placeholder="Cari nama, email, kode guru, atau mata pelajaran..."
               class="w-full sm:max-w-md rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
        <label for="teacher-sort" class="sr-only">Urutkan guru</label>
        <select id="teacher-sort" name="sort"
                class="rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
            <option value="latest" @selected($sort === 'latest')>Terbaru</option>
            <option value="oldest" @selected($sort === 'oldest')>Terlama</option>
            <option value="name_asc" @selected($sort === 'name_asc')>Nama A-Z</option>
            <option value="name_desc" @selected($sort === 'name_desc')>Nama Z-A</option>
        </select>
        <button type="submit"
                class="rounded-lg bg-gray-800 px-5 py-2.5 text-sm font-medium text-white transition hover:bg-gray-900">
            🔍 Cari
        </button>
        @if($search !== '')
            <a href="{{ route('admin.guru') }}"
               class="rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-center text-sm font-medium text-gray-700 transition hover:bg-gray-50">
                Reset
            </a>
        @endif
    </form>


    @if(session('success'))

        <div class="mb-6 bg-green-50 border border-green-200
                    text-green-700 px-4 py-3 rounded-lg">

            {{ session('success') }}

        </div>

    @endif


    <div class="bg-white rounded-xl shadow-sm
                border border-gray-100 overflow-hidden">

        <div class="overflow-x-auto">

            <table class="w-full">

                <thead>

                    <tr class="border-b bg-gray-50">

                        <th class="text-left px-6 py-4 text-sm"><input type="checkbox" id="select-all" onchange="toggleAll(this)"></th>
                        <th class="text-left px-6 py-4 text-sm">
                            No
                        </th>

                        <th class="text-left px-6 py-4 text-sm">
                            Nama Guru
                        </th>

                        <th class="text-left px-6 py-4 text-sm">
                            Email
                        </th>

                        <th class="text-left px-6 py-4 text-sm">
                            Kode Guru
                        </th>

                        <th class="text-left px-6 py-4 text-sm">
                            Mata Pelajaran
                        </th>

                        <th class="text-left px-6 py-4 text-sm">
                            Aksi
                        </th>

                    </tr>

                </thead>

                <tbody>

                    @forelse($teachers as $index => $teacher)

                        <tr class="border-b hover:bg-gray-50">

                            <td class="px-6 py-4"><input type="checkbox" class="row-checkbox" value="{{ $teacher->id }}"></td>

                            <td class="px-6 py-4">
                                {{ $index + 1 }}
                            </td>

                            <td class="px-6 py-4 font-medium">
                                {{ $teacher->name }}
                            </td>

                            <td class="px-6 py-4">
                                {{ $teacher->email }}
                            </td>

                            <td class="px-6 py-4">
                                @if($teacher->teacher)
                                    @foreach($teacher->teacher->codeSubjects as $pair)
                                        <div class="mb-1">
                                            <span class="inline-block px-2 py-0.5 bg-blue-100 text-blue-700 text-xs font-bold rounded mr-1">{{ $pair->code }}</span>
                                            <span class="text-xs text-gray-600">{{ $pair->subject?->name ?? 'Mapel belum dipilih' }}</span>
                                        </div>
                                    @endforeach
                                @else
                                    <span class="text-gray-400">-</span>
                                @endif
                            </td>

                            <td class="px-6 py-4">
                                {{ $teacher->teacher?->codeSubjects->pluck('subject.name')->filter()->unique()->implode(', ') ?: 'Belum dipilih' }}
                            </td>

                            <td class="px-6 py-4 align-middle">

                                <div class="flex items-center justify-center gap-2">

                                    <a href="{{ route('admin.guru.edit', $teacher) }}"
                                       class="inline-flex items-center gap-1.5 px-3 py-1.5
                                              bg-blue-600 hover:bg-blue-700
                                              text-white text-xs font-semibold
                                              rounded-lg shadow-xs transition">
                                        ✏️ Edit
                                    </a>


                                    <form method="POST"
                                          action="{{ route('admin.guru.destroy', $teacher) }}"
                                          data-delete-summary="Nama: {{ $teacher->name }} | Email: {{ $teacher->email }}"
                                          class="contents">

                                        @csrf
                                        @method('DELETE')

                                        <button type="button" data-confirm-delete
                                                class="inline-flex items-center gap-1.5 px-3 py-1.5
                                                       bg-red-600 hover:bg-red-700
                                                       text-white text-xs font-semibold
                                                       rounded-lg shadow-xs transition">
                                            🗑️ Hapus
                                        </button>

                                    </form>

                                </div>

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="6"
                                class="text-center py-10 text-gray-500">

                                Belum ada data guru.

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
        <p class="mt-2 text-sm text-slate-600">Sebanyak <strong id="bulk-delete-count">0</strong> guru akan dihapus.</p>
        <div class="mt-5 flex justify-end gap-3"><button type="button" id="cancel-bulk-delete" class="rounded-lg border px-4 py-2 text-sm">Batal</button><button type="button" id="confirm-bulk-delete" class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white">Ya, Hapus</button></div>
    </div>
</div>

<form id="bulk-delete-form" method="POST" action="{{ route('admin.guru.bulk-destroy') }}" class="hidden">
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