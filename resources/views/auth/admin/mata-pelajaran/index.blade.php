@extends('layouts.admin')

@section('page-title', 'Mata Pelajaran')

@section('content')

<div>

    <div class="flex justify-between items-center mb-6">

        <div>
            <h2 class="text-2xl font-bold text-gray-900">
                Mata Pelajaran
            </h2>

            <p class="text-gray-500 mt-1">
                Kelola mata pelajaran ClassSync.
            </p>
        </div>

        <a href="{{ route('admin.mata-pelajaran.create') }}"
           class="bg-blue-600 hover:bg-blue-700
                  text-white px-5 py-2.5 rounded-lg">

            + Tambah Mata Pelajaran

        </a>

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

                        <th class="text-left px-6 py-4 text-sm">
                            No
                        </th>

                        <th class="text-left px-6 py-4 text-sm">
                            Nama Mata Pelajaran
                        </th>

                        <th class="text-left px-6 py-4 text-sm">
                            Aksi
                        </th>

                    </tr>

                </thead>

                <tbody>

                    @forelse($subjects as $index => $subject)

                        <tr class="border-b hover:bg-gray-50">

                            <td class="px-6 py-4">
                                {{ $index + 1 }}
                            </td>

                            <td class="px-6 py-4 font-medium">
                                {{ $subject->name }}
                            </td>

                            <td class="px-6 py-4">

                                <div class="flex items-center gap-2">

                                    <a href="{{ route('admin.mata-pelajaran.edit', $subject) }}"
                                       class="inline-flex items-center gap-1.5 px-3 py-1.5
                                              bg-blue-600 hover:bg-blue-700
                                              text-white text-xs font-semibold
                                              rounded-lg shadow-xs transition">
                                        ✏️ Edit
                                    </a>

                                    <form method="POST"
                                          action="{{ route('admin.mata-pelajaran.destroy', $subject) }}"
                                          onsubmit="return confirm('Hapus mata pelajaran ini?')"
                                          class="inline">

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

                            <td colspan="3"
                                class="text-center py-10 text-gray-500">

                                Belum ada data mata pelajaran.

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </div>

</div>

@endsection