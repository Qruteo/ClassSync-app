@extends('layouts.admin')

@section('page-title', 'Tambah Kelas')

@section('content')

<div class="max-w-2xl">

    <div class="mb-6">

        <h2 class="text-2xl font-bold text-slate-900">
            Tambah Kelas
        </h2>

        <p class="text-slate-500 mt-1">
            Tambahkan kelas baru ke sistem.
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

        <form method="POST"
              action="{{ route('admin.kelas.store') }}">

            @csrf

            <div>

                <label for="name"
                       class="block text-sm font-medium text-slate-700 mb-2">

                    Nama Kelas

                </label>

                <input
                    type="text"
                    name="name"
                    id="name"
                    value="{{ old('name') }}"
                    placeholder="Contoh: XI RPL A"
                    required
                    autofocus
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

                    Simpan Kelas

                </button>

            </div>

        </form>

    </div>

</div>

@endsection