@extends('layouts.admin')

@section('page-title', 'Tambah Mata Pelajaran')

@section('content')

<div>

    <div class="mb-6">

        <h2 class="text-2xl font-bold text-gray-900">
            Tambah Mata Pelajaran
        </h2>

        <p class="text-gray-500 mt-1">
            Tambahkan mata pelajaran baru ke ClassSync.
        </p>

    </div>


    <div class="bg-white rounded-xl shadow-sm
                border border-gray-100 p-6">

        <form method="POST"
              action="{{ route('admin.mata-pelajaran.store') }}">

            @csrf

            <div class="mb-6">

                <label for="name"
                       class="block text-sm font-medium text-gray-700 mb-2">

                    Nama Mata Pelajaran

                </label>

                <input
                    type="text"
                    id="name"
                    name="name"
                    value="{{ old('name') }}"
                    required
                    maxlength="255"
                    placeholder="Contoh: Pemrograman Web"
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
                    value="{{ old('code') }}"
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

                    Simpan

                </button>

            </div>

        </form>

    </div>

</div>

@endsection