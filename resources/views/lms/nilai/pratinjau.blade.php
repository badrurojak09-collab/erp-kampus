@extends('layouts.app')

@section('judul', 'Pratinjau Nilai LMS')

@section('konten')
    <div class="space-y-5">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-indigo-600">
                        {{ $kelas->mataKuliah?->kode }} &middot; Kelas {{ $kelas->kode_kelas }}
                    </p>
                    <h2 class="text-lg font-semibold text-slate-900">{{ $komponen->nama }}</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Pratinjau nilai sebelum disimpan.
                    </p>
                </div>
                <a href="{{ route('lms.nilai.index', $kelas) }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali</a>
            </div>
        </div>

        <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold text-slate-700">NIM</th>
                        <th class="px-4 py-3 text-left font-semibold text-slate-700">Nama</th>
                        <th class="px-4 py-3 text-left font-semibold text-slate-700">Nilai Lama</th>
                        <th class="px-4 py-3 text-left font-semibold text-slate-700">Nilai Baru</th>
                        <th class="px-4 py-3 text-left font-semibold text-slate-700">Selisih</th>
                        <th class="px-4 py-3 text-left font-semibold text-slate-700">Catatan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($baris as $row)
                        <tr>
                            <td class="px-4 py-3 text-slate-700">{{ $row['mahasiswa']->nim }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $row['mahasiswa']->nama }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $row['lama'] ?? '-' }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $row['baru'] }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $row['selisih'] ?? '-' }}</td>
                            <td class="px-4 py-3 text-slate-700">
                                @if ($row['tanpa_nilai'])
                                    Belum ada nilai LMS
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($draft)
            <form method="POST" action="{{ route('lms.nilai.simpan', [$kelas, $komponen]) }}">
                @csrf
                <div class="flex justify-end">
                    <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                        Simpan Nilai
                    </button>
                </div>
            </form>
        @endif
    </div>
@endsection
