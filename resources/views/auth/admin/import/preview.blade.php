@extends('layouts.admin')

@section('page-title', 'Preview Hasil Validasi Import')

@section('content')

<div class="max-w-7xl mx-auto space-y-6">

    {{-- HEADER --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-slate-900 tracking-tight flex items-center gap-2">
                <span>📊</span> Preview Hasil Validasi Import
            </h2>
            <p class="text-slate-500 text-sm mt-1">
                Tinjau ringkasan data sebelum melakukan konfirmasi eksekusi ke database.
            </p>
        </div>

        <div class="flex items-center gap-3">
            <a href="{{ route('admin.import.index') }}"
               class="px-4 py-2 bg-white border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 transition text-sm font-medium shadow-sm">
                ← Batal / Upload Ulang
            </a>
        </div>
    </div>

    @php
        $sum = $batch['summary'];
        $type = $batch['type'];
        $rows = $batch['rows'];
        $options = $batch['options'] ?? [];
    @endphp

    {{-- SUMMARY STATS CARDS --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        {{-- TOTAL --}}
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Total Baris</p>
            <p class="text-3xl font-extrabold text-slate-900 mt-1">{{ $sum['total'] }}</p>
            <span class="text-[11px] text-slate-500">Baris spreadsheet terdeteksi</span>
        </div>

        {{-- VALID BARU --}}
        <div class="bg-emerald-50/60 p-5 rounded-2xl border border-emerald-200 shadow-sm">
            <p class="text-xs font-semibold text-emerald-700 uppercase tracking-wider">Valid (Baru)</p>
            <p class="text-3xl font-extrabold text-emerald-700 mt-1">{{ $sum['valid'] }}</p>
            <span class="text-[11px] text-emerald-600">Siap dimasukkan sebagai data baru</span>
        </div>

        {{-- DUPLIKAT --}}
        <div class="bg-amber-50/60 p-5 rounded-2xl border border-amber-200 shadow-sm">
            <p class="text-xs font-semibold text-amber-700 uppercase tracking-wider">Duplikat</p>
            <p class="text-3xl font-extrabold text-amber-700 mt-1">{{ $sum['duplicate'] }}</p>
            <span class="text-[11px] text-amber-600">Sudah ada di DB atau duplikat file</span>
        </div>

        {{-- INVALID / ERROR --}}
        <div class="bg-red-50/60 p-5 rounded-2xl border border-red-200 shadow-sm">
            <p class="text-xs font-semibold text-red-700 uppercase tracking-wider">Invalid / Error</p>
            <p class="text-3xl font-extrabold text-red-700 mt-1">{{ $sum['invalid'] }}</p>
            <span class="text-[11px] text-red-600">Gagal validasi format/referensi</span>
        </div>
    </div>

    {{-- SCHEDULE TIME SLOTS INFO --}}
    @if($type === 'schedule' && !empty($batch['time_slots']))
        <div class="bg-indigo-900 text-white rounded-2xl p-5 shadow-sm space-y-2.5">
            <div class="flex items-center gap-2 font-bold text-sm text-indigo-100">
                <span class="text-lg">⏰</span>
                <span>Waktu Jam Pelajaran (JP) yang Terdeteksi dari File Excel (Hari: {{ $options['day'] ?? 'Senin' }})</span>
            </div>
            <div class="flex flex-wrap gap-2 pt-1">
                @foreach($batch['time_slots'] as $jpSlot)
                    <div class="px-3 py-1.5 bg-slate-800 border border-slate-700 rounded-xl shadow-xs text-xs font-semibold text-white flex items-center gap-2">
                        <span class="w-5 h-5 rounded-md bg-blue-600 text-white flex items-center justify-center text-[10px] font-extrabold">JP{{ $jpSlot['jp'] }}</span>
                        <span class="font-mono text-emerald-300 text-xs">{{ $jpSlot['start'] }} - {{ $jpSlot['end'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- FORM KONFIRMASI --}}
    <form action="{{ route('admin.import.confirm') }}" method="POST" class="space-y-6">
        @csrf
        <input type="hidden" name="batch_id" value="{{ $batchId }}">

        {{-- STRATEGI DUPLIKAT --}}
        @if($sum['duplicate'] > 0)
        <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm space-y-3">
            <h3 class="text-base font-bold text-slate-900 flex items-center gap-2">
                <span>⚙️</span> Opsi Penanganan Data Duplikat ({{ $sum['duplicate'] }} baris)
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <label class="flex items-start gap-3 p-4 rounded-xl border border-slate-200 cursor-pointer hover:bg-slate-50 transition">
                    <input type="radio" name="duplicate_strategy" value="skip" checked class="mt-1 text-blue-600 focus:ring-blue-500">
                    <div>
                        <span class="font-bold text-sm text-slate-900 block">Lewati Data Duplikat (Skip)</span>
                        <span class="text-xs text-slate-500">Hanya memasukkan data baru yang belum ada di database. Data duplikat diabaikan.</span>
                    </div>
                </label>

                <label class="flex items-start gap-3 p-4 rounded-xl border border-slate-200 cursor-pointer hover:bg-slate-50 transition">
                    <input type="radio" name="duplicate_strategy" value="update" class="mt-1 text-blue-600 focus:ring-blue-500">
                    <div>
                        <span class="font-bold text-sm text-slate-900 block">Timpa Data Lama (Update / Overwrite)</span>
                        <span class="text-xs text-slate-500">Memperbarui record di database jika identifier (email/kode/kelas) sudah pernah terdaftar.</span>
                    </div>
                </label>
            </div>
        </div>
        @else
            <input type="hidden" name="duplicate_strategy" value="skip">
        @endif
        @if($type === 'schedule')
            <p class="text-xs text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2">
                Saat jadwal diperbarui, sesi dan presensi lama tetap tersimpan. Jadwal lama yang memiliki sesi akan diarsipkan dan tidak dipakai untuk scan berikutnya.
            </p>
        @endif

        {{-- DETAIL DATA TABLE --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
                <h3 class="font-bold text-slate-800 text-sm flex items-center gap-2">
                    <span>📋</span> Detail Rincian Baris Spreadsheet
                </h3>
                <span class="text-xs text-slate-500 uppercase font-semibold">Tipe Import: {{ strtoupper($type) }}</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-slate-700">
                    <thead class="bg-slate-100/70 border-b border-slate-200 text-xs font-bold text-slate-600 uppercase">
                        <tr>
                            <th class="px-5 py-3.5 w-16 text-center">Baris</th>
                            <th class="px-5 py-3.5">Detail Data</th>
                            @if($type === 'schedule')
                                <th class="px-5 py-3.5">Slot Jam Pelajaran (10 JP)</th>
                            @endif
                            <th class="px-5 py-3.5 w-40">Status Validasi</th>
                            <th class="px-5 py-3.5">Keterangan / Catatan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach($rows as $r)
                            @php
                                $d = $r['data'];
                                $st = $r['status'];
                            @endphp
                            <tr class="hover:bg-slate-50/60 transition {{ $st === 'invalid' ? 'bg-red-50/30' : ($st === 'duplicate' ? 'bg-amber-50/20' : '') }}">
                                <td class="px-5 py-4 text-center font-bold text-slate-400">
                                    #{{ $r['row_num'] }}
                                </td>

                                <td class="px-5 py-4 font-medium text-slate-900">
                                    @if($type === 'siswa')
                                        <div>
                                            <span class="font-bold text-slate-900 block">{{ $d['nama'] ?: '-' }}</span>
                                            <span class="text-xs text-slate-500">Email: {{ $d['email'] }} | NIS: {{ $d['nis'] ?: '-' }} | Kelas: {{ $d['kelas'] ?: '-' }}</span>
                                        </div>
                                    @elseif($type === 'guru')
                                        <div>
                                            <span class="font-bold text-slate-900 block">{{ $d['nama'] ?: '-' }}</span>
                                            <span class="text-xs text-slate-500">Email: {{ $d['email'] }}</span>
                                            <span class="block mt-0.5">
                                                @foreach(($d['code_subjects'] ?? []) as $pair)
                                                    <code class="inline-block px-1.5 py-0.5 bg-blue-100 rounded text-blue-700 font-bold text-[11px] mr-1">{{ $pair['code'] }}</code>
                                                    <span class="text-xs text-slate-500 mr-2">→ {{ $pair['subject_name'] ?? ($d['subject_name'] ?? '-') }}</span>
                                                @endforeach
                                            </span>
                                        </div>
                                    @elseif($type === 'kelas')
                                        <div>
                                            <span class="font-bold text-slate-900 block">{{ $d['nama_kelas'] }}</span>
                                            <span class="text-xs text-slate-500">Ruangan: {{ $d['ruangan'] ?: '-' }}</span>
                                        </div>
                                    @elseif($type === 'mata-pelajaran')
                                        <span class="font-bold text-slate-900 block">{{ $d['nama_mata_pelajaran'] }}</span>
                                        <span class="text-xs text-slate-500">Kode: {{ $d['subject_code'] ?? '-' }}</span>
                                    @elseif($type === 'schedule')
                                        <div>
                                            <span class="font-bold text-slate-900 block">Kelas: {{ $d['kelas'] }}</span>
                                            <span class="text-xs text-slate-500 font-medium">Hari: {{ $d['day'] }}</span>
                                        </div>
                                    @endif
                                </td>

                                @if($type === 'schedule')
                                    <td class="px-5 py-4">
                                        @if(!empty($d['slots']))
                                            <div class="flex flex-wrap gap-1.5 max-w-xl">
                                                @foreach($d['slots'] as $slot)
                                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-100 border border-slate-200 text-xs font-semibold text-slate-700 hover:border-blue-400 transition" title="{{ $slot['teacher_name'] }} ({{ $slot['start_time'] }} - {{ $slot['end_time'] }})">
                                                        <span class="text-[10px] font-bold text-slate-400">JP{{ $slot['jp'] }}{{ ($slot['jp_end'] ?? $slot['jp']) > $slot['jp'] ? '-'.($slot['jp_end'] ?? $slot['jp']) : '' }}:</span>
                                                        <span class="text-blue-700 font-bold">{{ $slot['kode_guru'] }}</span>
                                                        <span class="text-slate-600">{{ $slot['subject_name'] }}</span>
                                                        <span class="text-[10px] text-slate-500 font-mono">({{ $slot['start_time'] }}-{{ $slot['end_time'] }})</span>
                                                    </span>
                                                @endforeach
                                            </div>
                                        @else
                                            <span class="text-xs text-slate-400 italic">Tidak ada slot JP terisi</span>
                                        @endif
                                    </td>
                                @endif

                                <td class="px-5 py-4">
                                    @if($st === 'valid')
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 text-xs font-bold">
                                            <span>✓</span> Valid Baru
                                        </span>
                                    @elseif($st === 'duplicate')
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-100 text-amber-800 text-xs font-bold">
                                            <span>⚠️</span> Duplikat
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-red-100 text-red-800 text-xs font-bold">
                                            <span>❌</span> Invalid / Error
                                        </span>
                                    @endif
                                </td>

                                <td class="px-5 py-4 text-xs">
                                    @if($st === 'duplicate')
                                        <span class="text-amber-700 font-medium">{{ $r['dup_reason'] }}</span>
                                    @elseif($st === 'invalid')
                                        <ul class="list-disc ml-4 text-red-600 font-medium space-y-0.5">
                                            @foreach($r['errors'] as $err)
                                                <li>{{ $err }}</li>
                                            @endforeach
                                        </ul>
                                    @else
                                        <span class="text-slate-400">Siap di-import</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- ACTION BUTTONS --}}
        <div class="flex items-center justify-end gap-3 pt-2">
            <a href="{{ route('admin.import.index') }}"
               class="px-6 py-3 bg-white border border-slate-200 text-slate-700 rounded-xl font-bold hover:bg-slate-50 transition text-sm">
                Batal / Upload Ulang
            </a>

            <button type="submit"
                    {{ ($sum['valid'] + $sum['duplicate']) === 0 ? 'disabled' : '' }}
                    class="px-8 py-3.5 bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white rounded-xl font-bold shadow-md hover:shadow-lg transition flex items-center gap-2 text-sm">
                <span>🚀</span> Konfirmasi & Import ke Database ({{ $sum['valid'] + ($sum['duplicate'] > 0 ? $sum['duplicate'] : 0) }} Data) →
            </button>
        </div>
    </form>

</div>

@endsection
