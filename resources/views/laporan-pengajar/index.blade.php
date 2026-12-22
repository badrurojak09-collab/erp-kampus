@extends('layouts.app')

@section('judul', 'Laporan Pengajaran Dosen')

@section('konten')
<div class="space-y-4">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <form method="GET" action="" class="flex flex-wrap items-end gap-2">
            <div>
                <label for="tahun_akademik" class="mb-1 block text-xs font-medium text-slate-500">Tahun Akademik</label>
                <select id="tahun_akademik" name="tahun_akademik"
                        class="w-48 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                    <option value="">Semua Tahun</option>
                    @foreach (App\Models\TahunAkademik::aktif()->get() as $tahun)
                        <option value="{{ $tahun->id }}" @selected((string) $filters['tahun_akademik'] === (string) $tahun->id)>{{ $tahun->tahun }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="prodi_id" class="mb-1 block text-xs font-medium text-slate-500">Program Studi</label>
                <select id="prodi_id" name="prodi_id"
                        class="w-48 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                    <option value="">Semua Prodi</option>
                    @foreach (App\Models\Prodi::all() as $prodi)
                        <option value="{{ $prodi->id }}" @selected((string) $filters['prodi_id'] === (string) $prodi->id)>{{ $prodi->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="dosen_id" class="mb-1 block text-xs font-medium text-slate-500">Dosen</label>
                <select id="dosen_id" name="dosen_id"
                        class="w-48 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                    <option value="">Semua Dosen</option>
                    @foreach (App\Models\Dosen::aktif()->get() as $d)
                        <option value="{{ $d->id }}" @selected((string) $filters['dosen_id'] === (string) $d->id)>{{ $d->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="bagian" class="mb-1 block text-xs font-medium text-slate-500">Bagian Laporan</label>
                <select id="bagian" name="bagian"
                        class="w-48 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                    <option value="pengajaran" @selected(($filters['bagian'] ?? 'pengajaran') === 'pengajaran')>Pengajaran</option>
                    <option value="bimbingan" @selected(($filters['bagian'] ?? 'pengajaran') === 'bimbingan')>Bimbingan Skripsi</option>
                    <option value="penguji" @selected(($filters['bagian'] ?? 'pengajaran') === 'penguji')>Penguji Sidang</option>
                    <option value="tugas" @selected(($filters['bagian'] ?? 'pengajaran') === 'tugas')>Tugas Tambahan/Jabatan</option>
                </select>
            </div>
            <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Tampilkan</button>
        </form>

        @can('admin_akademik')
        <a href="{{ route('laporan-pengajar.saya') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
            Laporan Pengajaran Saya
        </a>
        @endcan
    </div>

    @if($laporan['dosen'])
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="px-4 py-3 border-b border-slate-200">
            <h2 class="font-medium text-slate-800">{{ ucfirst($laporan['bagian']) }} - {{ $laporan['dosen']->nama }}</h2>
            @if($laporan['prodi']) <p class="text-xs text-slate-500">Program Studi: {{ $laporan['prodi']->nama }}</span></p>@endif
            @if($laporan['tahun_akademik']) <p class="text-xs text-slate-500">Tahun Akademik: {{ $laporan['tahun_akademik']->tahun }}</span></p>@endif
        </div>

        <div class="px-4 py-3">
            @if($laporan['data'])
                <div class="space-y-2 text-sm">
                    @foreach($laporan['data'] as $row)
                        <div class="p-3 rounded border-t @if($loop->first)border-slate-200@endif bg-slate-50">
                            <p class="font-medium text-slate-700">{{ $row['kategori'] ?? '' }}</p>
                            <p class="font-semibold text-slate-800">{{ $row['value'] ?? '' }}</p>
                            @if($row['detail']) <p class="text-xs text-slate-500">{{ $row['detail'] }}</p>@endif
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-slate-500 text-center py-8">Tidak ada data untuk filter yang dipilih.</p>
            @endif
        </div>
    </div>
    @endif

    <div class="pt-4 flex gap-2">
        @can('admin_akademik|operator_prodi')
        <a href="?bagian={{ ($filters['bagian'] ?? 'pengajaran') }}" class="rounded-lg bg-indigo-600 px-3 py-2 text-sm font-medium text-white hover:bg-indigo-700">
            Ekspor XLSX
        </a>
        <a href="?bagian={{ ($filters['bagian'] ?? 'pengajaran') }}&ekspor.csv" class="rounded-lg bg-green-600 px-3 py-2 text-sm font-medium text-white hover:bg-green-700">
            Ekspor CSV
        </a>
        @endcan
    </div>
</div>
@endsection