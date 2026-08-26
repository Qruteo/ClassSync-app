@extends('layouts.teacher')

@section('title', 'My Sessions | ClassSync')

@section('page-title', 'My Sessions')

@section('content')

<div class="max-w-7xl mx-auto space-y-6">

    <div>
        <h1 class="text-3xl font-bold text-slate-900">
            My Teaching Sessions
        </h1>
        <p class="mt-1 text-sm text-slate-500">
            Daftar seluruh riwayat sesi mengajar yang telah Anda buka dan materi pembelajaran yang diajarkan.
        </p>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">

        <div class="px-6 py-5 border-b border-slate-200 flex items-center justify-between">
            <div>
                <h2 class="text-lg font-bold text-slate-900">
                    Riwayat Sesi Mengajar
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Informasi kelas, mata pelajaran, materi, dan status submit sesi.
                </p>
            </div>
            <span class="px-3 py-1 rounded-full text-xs font-bold bg-blue-50 text-blue-700 border border-blue-100">
                Total Sesi: {{ $sessions->count() }}
            </span>
        </div>

        @if($sessions->isEmpty())

            <div class="px-6 py-16 text-center">
                <div class="w-16 h-16 rounded-2xl bg-slate-100 flex items-center justify-center text-3xl mx-auto mb-3">
                    📚
                </div>
                <h3 class="text-base font-bold text-slate-800">
                    Belum ada sesi mengajar
                </h3>
                <p class="mt-1 text-xs text-slate-500">
                    Sesi mengajar yang Anda scan dan buka akan tampil di sini.
                </p>
            </div>

        @else

            <div class="overflow-x-auto">

                <table class="w-full text-left border-collapse">

                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-500 uppercase tracking-wider">
                            <th class="px-6 py-4">Tanggal & Waktu Sesi</th>
                            <th class="px-6 py-4">Kelas & Ruangan</th>
                            <th class="px-6 py-4">Mata Pelajaran</th>
                            <th class="px-6 py-4">Materi Pembelajaran</th>
                            <th class="px-6 py-4">Waktu Submit (End)</th>
                            <th class="px-6 py-4">Status</th>
                            <th class="px-6 py-4 text-right">Aksi</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-200 text-sm">

                        @foreach($sessions as $session)

                            <tr class="hover:bg-slate-50 transition">

                                {{-- TANGGAL & START --}}
                                <td class="px-6 py-4 font-medium text-slate-900">
                                    {{ \Carbon\Carbon::parse($session->session_date)->format('d M Y') }}
                                    <span class="block text-xs text-slate-400 font-normal mt-0.5">
                                        Buka: {{ \Carbon\Carbon::parse($session->start_time)->format('H:i') }} WIB
                                    </span>
                                </td>

                                {{-- KELAS --}}
                                <td class="px-6 py-4">
                                    <div class="font-bold text-slate-800">
                                        {{ $session->schedule?->classRoom?->name ?? '-' }}
                                    </div>
                                    <div class="text-xs text-slate-500">
                                        {{ $session->schedule?->classRoom?->room ?? '-' }}
                                    </div>
                                </td>

                                {{-- MAPEL --}}
                                <td class="px-6 py-4 font-medium text-slate-700">
                                    {{ $session->schedule?->subject?->name ?? '-' }}
                                </td>

                                {{-- MATERI PEMBELAJARAN --}}
                                <td class="px-6 py-4">
                                    @if($session->material)
                                        <span class="font-semibold text-slate-800 block max-w-xs truncate" title="{{ $session->material }}">
                                            {{ $session->material }}
                                        </span>
                                    @else
                                        <span class="text-slate-400 italic text-xs">Belum diisi</span>
                                    @endif
                                </td>

                                {{-- WAKTU SUBMIT --}}
                                <td class="px-6 py-4">
                                    @if($session->end_time && $session->status === 'completed')
                                        <span class="font-semibold text-emerald-700 bg-emerald-50 px-2.5 py-1 rounded-lg text-xs border border-emerald-200">
                                            {{ \Carbon\Carbon::parse($session->end_time)->format('H:i:s') }} WIB
                                        </span>
                                    @else
                                        <span class="text-amber-600 text-xs font-semibold bg-amber-50 px-2.5 py-1 rounded-lg border border-amber-200">
                                            Belum Submit
                                        </span>
                                    @endif
                                </td>

                                {{-- STATUS --}}
                                <td class="px-6 py-4">
                                    @if($session->status === 'ongoing')
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                                            Ongoing
                                        </span>
                                    @elseif($session->status === 'completed')
                                        <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-bold bg-blue-50 text-blue-700 border border-blue-200">
                                            ✓ Submited
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-600">
                                            {{ ucfirst($session->status ?? 'Unknown') }}
                                        </span>
                                    @endif
                                </td>

                                {{-- AKSI --}}
                                <td class="px-6 py-4 text-right">
                                    <a
                                        href="{{ route('teacher.session', ['classSession' => $session->id]) }}"
                                        class="inline-flex items-center gap-1 text-blue-600 hover:text-blue-700 font-bold text-xs bg-blue-50 hover:bg-blue-100 px-3 py-1.5 rounded-lg transition"
                                    >
                                        Detail →
                                    </a>
                                </td>

                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>

        @endif

    </div>

</div>

@endsection