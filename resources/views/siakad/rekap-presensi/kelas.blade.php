@extends('layouts.app')

@section('judul', 'Rekap Presensi Kelas')

@section('konten')
    <div class="space-y-5">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-indigo-600">{{ $kelas->mataKuliah?->kode }} &middot; Kelas {{ $kelas->kode_kelas }}</p>
                    <h2 class="text-lg font-semibold text-slate-900">Rekap Presensi {{ $kelas->mataKuliah?->nama }}</h2>
                    <p class="text-sm text-slate-500">
                        {{ $kelas->tahunAkademik?->label }} &middot; {{ $kelas->dosen?->nama ?? '-' }}
                        &middot; {{ $total_pertemuan }} pertemuan tercatat
                        &middot; Ambang kehadiran minimal {{ rtrim(rtrim(number_format($ambang, 2, ',', '.'), '0'), ',') }}%
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('rekap-presensi.csv', $kelas) }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Ekspor CSV</a>
                    <a href="{{ route('rekap-presensi.xlsx', $kelas) }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Ekspor XLSX</a>
                    <a href="{{ route('kelas.show', $kelas) }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali</a>
                </div>
            </div>
        </div>

        @php
            $peringatan = collect($baris)->filter(fn ($item) => in_array($item['status'], ['peringatan', 'tidak_memenuhi'], true));
        @endphp

        @if ($peringatan->isNotEmpty())
            <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                <strong>Perhatian:</strong> {{ $peringatan->count() }} mahasiswa kehadirannya di bawah ambang {{ rtrim(rtrim(number_format($ambang, 2, ',', '.'), '0'), ',') }}%.
                Status kehadiran hanya penanda syarat ujian; ujian tidak diblokir otomatis.
            </div>
        @endif

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">NIM</th>
                            <th class="px-5 py-3">Nama</th>
                            <th class="px-3 py-3">Hadir</th>
                            <th class="px-3 py-3">Izin</th>
                            <th class="px-3 py-3">Sakit</th>
                            <th class="px-3 py-3">Alfa</th>
                            <th class="px-3 py-3">Total</th>
                            <th class="px-3 py-3">Persentase</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3">Syarat Ujian</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($baris as $item)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3 font-medium text-slate-700">{{ $item['mahasiswa']->nim }}</td>
                                <td class="px-5 py-3">{{ $item['mahasiswa']->nama }}</td>
                                <td class="px-3 py-3 text-slate-600">{{ $item['hadir'] }}</td>
                                <td class="px-3 py-3 text-slate-600">{{ $item['izin'] }}</td>
                                <td class="px-3 py-3 text-slate-600">{{ $item['sakit'] }}</td>
                                <td class="px-3 py-3 text-slate-600">{{ $item['alfa'] }}</td>
                                <td class="px-3 py-3 text-slate-600">{{ $item['total'] }}</td>
                                <td class="px-3 py-3 font-semibold text-slate-800">
                                    {{ $item['persentase'] === null ? '-' : rtrim(rtrim(number_format($item['persentase'], 2, ',', '.'), '0'), ',').'%' }}
                                </td>
                                <td class="px-5 py-3">
                                    <span @class([
                                        'rounded-full px-2.5 py-1 text-xs font-semibold',
                                        'bg-emerald-100 text-emerald-800' => $item['status'] === 'aman',
                                        'bg-amber-100 text-amber-800' => $item['status'] === 'peringatan',
                                        'bg-rose-100 text-rose-800' => $item['status'] === 'tidak_memenuhi',
                                    ])>{{ $labelStatusKehadiran($item['status']) }}</span>
                                </td>
                                <td class="px-5 py-3 text-slate-600">
                                    @if ($item['memenuhi'] === null)
                                        -
                                    @elseif ($item['memenuhi'])
                                        <span class="font-medium text-emerald-700">Memenuhi</span>
                                    @else
                                        <span class="font-medium text-rose-700">Belum memenuhi</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="10" class="px-5 py-10 text-center text-slate-500">Belum ada mahasiswa dengan KRS disetujui.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
