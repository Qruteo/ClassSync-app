@extends('layouts.admin')

@section('page-title', 'Tambah Mata Pelajaran')

@section('content')

<div>

    <div class="mb-6">

        <h2 class="text-2xl font-bold text-slate-900">
            Tambah Mata Pelajaran
        </h2>

        <p class="text-slate-500 mt-1">
            Tambahkan mata pelajaran baru ke ClassSync.
        </p>

    </div>


    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">

        <form method="POST"
              action="{{ route('admin.mata-pelajaran.store') }}">

            @csrf

            <div class="mb-6">

                <label for="name"
                       class="block text-sm font-medium text-slate-700 mb-2">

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
                    class="w-full rounded-lg border-slate-300 px-4 py-2.5 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500">

                @error('name')

                    <p class="mt-2 text-sm text-red-600">
                        {{ $message }}
                    </p>

                @enderror

            </div>

            <div class="mb-6">
                <label for="code" class="block text-sm font-medium text-slate-700 mb-2">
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
                    class="w-full rounded-lg border-slate-300 px-4 py-2.5 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500">

                <p class="mt-1 text-xs text-slate-500">Gunakan huruf, angka, tanda hubung, atau garis bawah. Kode harus unik.</p>

                @error('code')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>


            <div class="flex items-center gap-3">

                <a href="{{ route('admin.mata-pelajaran') }}"
                   class="px-5 py-2.5 rounded-lg border border-slate-300
                          bg-white text-slate-700 transition hover:bg-slate-50">

                    Batal

                </a>

                <button type="submit"
                        class="rounded-lg bg-blue-600 px-5 py-2.5
                               font-semibold text-white transition hover:bg-blue-700">

                    Simpan

                </button>

            </div>

        </form>

    </div>

</div>

@endsection