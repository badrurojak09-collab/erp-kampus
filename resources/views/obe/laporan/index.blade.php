@extends('layouts.app')

@section('judul', 'Laporan OBE')

@section('konten')
    <div class="space-y-5">
        <div class="poles-card poles-card-pad">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="poles-heading-md">Laporan OBE</h2>
                    <p class="mt-1 text-sm poles-body">Ringkasan ketercapaian CPL per program studi dan tahun akademik.</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('obe.laporan.pdf', ['prodi_id' => $prodi->id, 'tahun_akademik_id' => $tahun?->id]) }}"
                       class="poles-btn poles-btn-secondary" target="_blank">PDF</a>
                    <a href="{{ route('obe.laporan.xlsx', ['prodi_id' => $prodi->id, 'tahun_akademik_id' => $tahun?->id]) }}"
                       class="poles-btn poles-btn-secondary">XLSX</a>
                    <a href="{{ route('obe.laporan.csv', ['prodi_id' => $prodi->id, 'tahun_akademik_id' => $tahun?->id]) }}"
                       class="poles-btn poles-btn-secondary">CSV</a>
                </div>
            </div>

            <form method="GET" action="{{ route('obe.laporan.index') }}" class="mt-4 grid gap-3 md:grid-cols-3">
                <select name="prodi_id" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach ($daftarProdi as $p)
                        <option value="{{ $p->id }}" @selected($prodi->id == $p->id)>{{ $p->nama }}</option>
                    @endforeach
                </select>
                <select name="tahun_akademik_id" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach ($daftarTahun as $t)
                        <option value="{{ $t->id }}" @selected($tahun?->id == $t->id)>{{ $t->tahun }} {{ $t->semester }}</option>
                    @endforeach
                </select>
                <button type="submit" class="poles-btn poles-btn-primary" style="min-height:40px;">Tampilkan</button>
            </form>

            <div class="mt-5 overflow-x-auto">
                <table class="tabel-kartu min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold text-slate-700">CPL</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-700">Kategori</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-700">Nilai Rata-rata</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($cplList as $cpl)
                            <tr>
                                <td class="px-4 py-3 font-medium text-slate-900">{{ $cpl->kode }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ str_replace('_', ' ', $cpl->kategori) }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $cplNilai[$cpl->id] ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-4 py-6 text-center text-sm text-slate-500">
                                    Belum ada data CPL.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
