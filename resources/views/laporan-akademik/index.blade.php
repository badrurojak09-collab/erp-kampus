@extends('layouts.app')

@section('judul', 'Laporan Skripsi & Yudisium')

@section('konten')
    @php
        $query = array_filter($filter, fn ($nilai) => $nilai !== null);
    @endphp
    <div class="space-y-5">
        <form method="GET" action="{{ route('laporan-akademik.index') }}" class="flex flex-wrap items-end gap-2 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            @if ($bolehPilihProdi)
                <div>
                    <label for="prodi_id" class="mb-1 block text-xs font-medium text-slate-500">Prodi</label>
                    <select id="prodi_id" name="prodi_id" class="w-48 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua</option>
                        @foreach ($prodi as $item)
                            <option value="{{ $item->id }}" @selected((int) $filter['prodi_id'] === $item->id)>{{ $item->nama }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div>
                <label for="tahun_akademik_id" class="mb-1 block text-xs font-medium text-slate-500">Tahun Akademik</label>
                <select id="tahun_akademik_id" name="tahun_akademik_id" class="w-52 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="">Semua</option>
                    @foreach ($tahunAkademik as $item)
                        <option value="{{ $item->id }}" @selected((int) $filter['tahun_akademik_id'] === $item->id)>{{ $item->label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="wisuda_id" class="mb-1 block text-xs font-medium text-slate-500">Periode Wisuda</label>
                <select id="wisuda_id" name="wisuda_id" class="w-44 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="">Semua</option>
                    @foreach ($wisuda as $item)
                        <option value="{{ $item->id }}" @selected((int) $filter['wisuda_id'] === $item->id)>{{ $item->tahun_wisuda }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Tampilkan</button>
        </form>

        @foreach ([
            ['kunci' => 'skripsi', 'judul' => 'Daftar Pengajuan Skripsi', 'data' => $skripsi, 'kolom' => ['NIM', 'Nama', 'Prodi', 'Judul', 'Pembimbing 1', 'Status']],
            ['kunci' => 'sidang', 'judul' => 'Daftar Jadwal Sidang', 'data' => $sidang, 'kolom' => ['NIM', 'Nama', 'Prodi', 'Judul', 'Tanggal', 'Jam', 'Ruang', 'Status']],
            ['kunci' => 'yudisium', 'judul' => 'Daftar Lulus Yudisium', 'data' => $yudisium, 'kolom' => ['NIM', 'Nama', 'Prodi', 'Tahun', 'Tanggal Yudisium', 'IPK', 'Nomor Ijazah']],
            ['kunci' => 'wisuda', 'judul' => 'Daftar Peserta Wisuda', 'data' => $pesertaWisuda, 'kolom' => ['Tahun', 'NIM', 'Nama', 'Prodi', 'Tanggal Daftar', 'Status']],
        ] as $laporan)
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-4">
                    <h2 class="text-sm font-semibold text-slate-900">{{ $laporan['judul'] }}</h2>
                    <div class="flex flex-wrap gap-2 text-xs">
                        <a href="{{ route('laporan-akademik.'.$laporan['kunci'].'.cetak', $query) }}" target="_blank" rel="noopener"
                           class="rounded-lg bg-indigo-600 px-3 py-1.5 font-semibold text-white hover:bg-indigo-700">Cetak / PDF</a>
                        <a href="{{ route('laporan-akademik.'.$laporan['kunci'].'.pdf', $query) }}"
                           class="rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-1.5 font-semibold text-indigo-700 hover:bg-indigo-100">Unduh PDF</a>
                        <a href="{{ route('laporan-akademik.'.$laporan['kunci'].'.xlsx', $query) }}"
                           class="rounded-lg border border-emerald-300 bg-emerald-50 px-3 py-1.5 font-semibold text-emerald-700 hover:bg-emerald-100">XLSX</a>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                @foreach ($laporan['kolom'] as $kolom)
                                    <th class="px-5 py-3">{{ $kolom }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($laporan['data'] as $baris)
                                <tr class="hover:bg-slate-50">
                                    @foreach ($baris as $nilai)
                                        <td class="px-5 py-3 text-slate-600">{{ is_scalar($nilai) ? $nilai : '-' }}</td>
                                    @endforeach
                                </tr>
                            @empty
                                <tr><td colspan="{{ count($laporan['kolom']) }}" class="px-5 py-8 text-center text-slate-500">Belum ada data.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endforeach
    </div>
@endsection
