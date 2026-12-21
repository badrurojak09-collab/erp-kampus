@extends('layouts.app')

@section('judul', 'Laporan MBKM')

@section('konten')
    <div class="space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <form method="GET" action="{{ route('mbkm.laporan') }}" class="flex flex-wrap items-end gap-2">
                <div>
                    <label for="prodi_id" class="mb-1 block text-xs font-medium text-slate-500">Program Studi</label>
                    <select id="prodi_id" name="prodi_id" class="w-48 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua prodi</option>
                        @foreach ($prodi as $p)
                            <option value="{{ $p->id }}" @selected((int) $filter['prodi_id'] === $p->id)>{{ $p->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="tahun_akademik_id" class="mb-1 block text-xs font-medium text-slate-500">Tahun Akademik</label>
                    <select id="tahun_akademik_id" name="tahun_akademik_id" class="w-48 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua tahun</option>
                        @foreach ($tahunAkademik as $tahun)
                            <option value="{{ $tahun->id }}" @selected((int) $filter['tahun_akademik_id'] === $tahun->id)>{{ $tahun->label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="status" class="mb-1 block text-xs font-medium text-slate-500">Status</label>
                    <select id="status" name="status" class="w-36 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua</option>
                        @foreach (\App\Models\MbkmPendaftar::STATUS as $nilai => $label)
                            <option value="{{ $nilai }}" @selected($filter['status'] === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Tampilkan</button>
            </form>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('mbkm.laporan.xlsx', request()->query()) }}" class="rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm font-medium text-emerald-700 hover:bg-emerald-100">Ekspor XLSX</a>
                <a href="{{ route('mbkm.index') }}" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Kembali</a>
            </div>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-3">NIM</th>
                            <th class="px-4 py-3">Nama</th>
                            <th class="px-4 py-3">Prodi</th>
                            <th class="px-4 py-3">Program</th>
                            <th class="px-4 py-3">Jenis</th>
                            <th class="px-4 py-3">Mitra</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Mata Kuliah</th>
                            <th class="px-4 py-3">SKS</th>
                            <th class="px-4 py-3">Nilai</th>
                            <th class="px-4 py-3">Status Konversi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($baris as $item)
                            <tr>
                                <td class="px-4 py-2 text-slate-600">{{ $item['nim'] }}</td>
                                <td class="px-4 py-2 font-medium text-slate-800">{{ $item['nama'] }}</td>
                                <td class="px-4 py-2 text-slate-600">{{ $item['prodi'] }}</td>
                                <td class="px-4 py-2 text-slate-600">{{ $item['program'] }}</td>
                                <td class="px-4 py-2 text-slate-600">{{ $item['jenis'] }}</td>
                                <td class="px-4 py-2 text-slate-600">{{ $item['mitra'] }}</td>
                                <td class="px-4 py-2 text-slate-600">{{ $item['status'] }}</td>
                                <td class="px-4 py-2 text-slate-600">{{ $item['mata_kuliah'] }}</td>
                                <td class="px-4 py-2 text-slate-600">{{ $item['sks'] }}</td>
                                <td class="px-4 py-2 text-slate-600">{{ $item['nilai_huruf'] }}</td>
                                <td class="px-4 py-2 text-slate-600">{{ $item['status_konversi'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="11" class="px-4 py-8 text-center text-slate-500">Belum ada data MBKM.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
