@extends('layouts.app')

@section('judul', 'Rekap Tugas')

@section('konten')
    <div class="space-y-5">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-indigo-600">
                        {{ $kelas->mataKuliah?->kode }} &middot; Kelas {{ $kelas->kode_kelas }}
                    </p>
                    <h2 class="text-lg font-semibold text-slate-900">{{ $tugas->judul }}</h2>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('lms.tugas.rekap', [$kelas, $tugas]) }}"
                       class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
                        Semua
                    </a>
                    <a href="{{ route('lms.tugas.rekap', [$kelas, $tugas, 'filter' => 'perlu_dicek']) }}"
                       class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
                        Perlu dicek
                    </a>
                    <a href="{{ route('lms.tugas.rekap.csv', [$kelas, $tugas]) }}"
                       class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
                        Ekspor CSV
                    </a>
                    <a href="{{ route('lms.tugas.rekap.xlsx', [$kelas, $tugas]) }}"
                       class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
                        Ekspor XLSX
                    </a>
                    <a href="{{ route('lms.tugas.show', [$kelas, $tugas]) }}" class="text-sm text-slate-600 hover:text-slate-900">
                        &larr; Kembali
                    </a>
                </div>
            </div>
        </div>

        <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold text-slate-700">NIM</th>
                        <th class="px-4 py-3 text-left font-semibold text-slate-700">Nama</th>
                        <th class="px-4 py-3 text-left font-semibold text-slate-700">Status</th>
                        <th class="px-4 py-3 text-left font-semibold text-slate-700">Nilai</th>
                        <th class="px-4 py-3 text-left font-semibold text-slate-700">Terlambat</th>
                        <th class="px-4 py-3 text-left font-semibold text-slate-700">Waktu Kirim</th>
                        <th class="px-4 py-3 text-left font-semibold text-slate-700">Kemiripan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($baris as $row)
                        <tr>
                            <td class="px-4 py-3 text-slate-700">{{ $row['mahasiswa']->nim }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $row['mahasiswa']->nama }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $row['status'] }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $row['pengumpulan']?->nilai ?? '-' }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $row['pengumpulan']?->terlambat ? 'Ya' : 'Tidak' }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $row['pengumpulan']?->submitted_at?->format('d/m/Y H:i') ?? '-' }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $row['kemiripan'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
