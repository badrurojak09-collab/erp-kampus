@extends('layouts.app')

@section('judul', 'Master Data Mutu')

@section('konten')
    <div class="space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <form method="GET" action="{{ route('spmi.master.index') }}" class="flex flex-wrap items-end gap-2">
                <div>
                    <label for="jenis" class="mb-1 block text-xs font-medium text-slate-500">Jenis master</label>
                    <select id="jenis" name="jenis" class="w-56 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua jenis</option>
                        @foreach ($jenisLabel as $kode => $label)
                            <option value="{{ $kode }}" @selected($filter['jenis'] === $kode)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="q" class="mb-1 block text-xs font-medium text-slate-500">Cari</label>
                    <input id="q" name="q" type="search" value="{{ $filter['q'] }}" placeholder="Kode atau nama" class="w-48 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Tampilkan</button>
            </form>
            @if ($bisaKelola)
                <a href="{{ route('spmi.master.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Tambah Master</a>
            @endif
        </div>

        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-900">
            Master data acuan dipakai sebagai pilihan di seluruh modul SPMI &amp; AMI. Ubah nama, urutan, aktif/nonaktif, dan dasar hukum di sini tanpa mengubah kode. Data lama tetap memakai fallback bila master dinonaktifkan.
        </div>

        @forelse ($kelompok as $jenis => $daftar)
            <div class="poles-card overflow-hidden">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-4">
                    <h2 class="poles-heading-md">{{ \App\Models\MasterMutu::jenisLabel($jenis) }} <span class="font-normal text-slate-400">({{ $daftar->count() }})</span></h2>
                    @if ($bisaKelola)
                        <a href="{{ route('spmi.master.create', ['jenis' => $jenis]) }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-800">Tambah di jenis ini</a>
                    @endif
                </div>
                <div class="overflow-x-auto">
                    <table class="tabel-kartu min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-5 py-2">Urutan</th>
                                <th class="px-5 py-2">Kode</th>
                                <th class="px-5 py-2">Nama</th>
                                <th class="px-5 py-2">Nilai</th>
                                <th class="px-5 py-2">Dasar Hukum / Rujukan</th>
                                <th class="px-5 py-2">Status</th>
                                @if ($bisaKelola)
                                    <th class="px-5 py-2 text-right">Aksi</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($daftar as $item)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-5 py-2 text-slate-500" data-label="Urutan">{{ $item->urutan }}</td>
                                    <td class="px-5 py-2 font-mono text-xs text-slate-600" data-label="Kode">{{ $item->kode }}</td>
                                    <td class="tabel-kartu-judul px-5 py-2 text-slate-800">
                                        {{ $item->nama }}
                                        @if ($item->catatan)<span class="block text-xs font-medium text-slate-500">{{ $item->catatan }}</span>@endif
                                    </td>
                                    <td class="px-5 py-2 text-slate-600" data-label="Nilai">{{ $item->nilai !== null ? number_format((float) $item->nilai, 2, ',', '.') : '-' }}</td>
                                    <td class="px-5 py-2 text-xs text-slate-600" data-label="Dasar Hukum">{{ $item->dasar_hukum ?? '-' }}</td>
                                    <td class="px-5 py-2" data-label="Status">
                                        <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $item->is_aktif ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">{{ $item->is_aktif ? 'Aktif' : 'Nonaktif' }}</span>
                                    </td>
                                    @if ($bisaKelola)
                                        <td class="px-5 py-2 text-right" data-label="Aksi">
                                            <div class="flex justify-end gap-2">
                                                <a href="{{ route('spmi.master.edit', $item) }}" class="text-xs font-medium text-indigo-700 hover:underline">Ubah</a>
                                                <form method="POST" action="{{ route('spmi.master.destroy', $item) }}" onsubmit="return confirm('Hapus master data ini?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="text-xs font-medium text-rose-700 hover:underline">Hapus</button>
                                                </form>
                                            </div>
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @empty
            <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500 shadow-sm">Belum ada master data acuan pada filter ini.</div>
        @endforelse
    </div>
@endsection
