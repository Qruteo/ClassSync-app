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
                                    @foreach($teacher->teacher->codes as $code)
                                        <span class="inline-block px-2 py-0.5 bg-blue-100 text-blue-700 text-xs font-bold rounded mr-1">{{ $code }}</span>
                                    @endforeach
                                @else
                                    <span class="text-gray-400">-</span>
                                @endif
                            </td>

                            <td class="px-6 py-4">
                                @if($teacher->teacher?->subject)
                                    <div class="font-medium">{{ $teacher->teacher->subject->name }}</div>
                                    <div class="text-xs text-gray-500">ID: {{ $teacher->teacher->subject->id }}</div>
                                @else
                                    <span class="text-gray-400">Belum dipilih</span>
                                @endif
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
                                          onsubmit="return confirm('Hapus guru ini?')"
                                          class="contents">

                                        @csrf
                                        @method('DELETE')

                                        <button type="submit"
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

<form id="bulk-delete-form" method="POST" action="{{ route('admin.guru.bulk-destroy') }}" class="hidden">
    @csrf
    <div id="bulk-delete-inputs"></div>
</form>

@push('scripts')
<script>
    function toggleAll(source) { document.querySelectorAll('.row-checkbox').forEach(checkbox => { checkbox.checked = source.checked; }); }
    function submitBulkDelete(label) { const selected = [...document.querySelectorAll('.row-checkbox:checked')]; if (!selected.length) { alert('Pilih minimal satu data.'); return false; } if (!confirm(`Hapus ${selected.length} ${label} terpilih?`)) return false; document.getElementById('bulk-delete-inputs').innerHTML = selected.map(item => `<input type="hidden" name="selected_ids[]" value="${item.value}">`).join(''); return true; }
</script>
@endpush