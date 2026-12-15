@extends('layouts.app')

@section('judul', 'Detail Aset')

@section('konten')
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('inventaris.aset.index') }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali</a>
            <div class="flex gap-2">
                <a href="{{ route('inventaris.aset.edit', $aset) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Ubah</a>
                <form method="POST" action="{{ route('inventaris.aset.destroy', $aset) }}" onsubmit="return confirm('Hapus aset ini?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rounded-lg border border-rose-200 px-4 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-50">Hapus</button>
                </form>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-lg font-semibold text-slate-900">{{ $aset->nama }}</h2>
            <p class="text-sm text-slate-500">{{ $aset->kode_aset }} &middot; {{ $aset->kategori }}</p>

            <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2 lg:grid-cols-3">
                <div><dt class="text-slate-500">Lokasi / Ruang</dt><dd class="font-medium text-slate-800">{{ $aset->lokasi }}</dd></div>
                <div><dt class="text-slate-500">Penanggung Jawab</dt><dd class="font-medium text-slate-800">{{ $aset->penanggung_jawab ?? '-' }}</dd></div>
                <div><dt class="text-slate-500">Tanggal Perolehan</dt><dd class="font-medium text-slate-800">{{ $aset->tanggal_perolehan?->format('d/m/Y') }}</dd></div>
                <div><dt class="text-slate-500">Harga Perolehan</dt><dd class="font-medium text-slate-800">Rp {{ number_format((float) $aset->harga_perolehan, 0, ',', '.') }}</dd></div>
                <div><dt class="text-slate-500">Kondisi</dt><dd class="font-medium text-slate-800">{{ $aset->label_kondisi }}</dd></div>
                <div><dt class="text-slate-500">Status</dt><dd class="font-medium text-slate-800">{{ $aset->label_status }}</dd></div>
                @if ($aset->keterangan)
                    <div class="sm:col-span-2 lg:col-span-3"><dt class="text-slate-500">Keterangan</dt><dd class="font-medium text-slate-800">{{ $aset->keterangan }}</dd></div>
                @endif
            </dl>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h3 class="mb-3 text-sm font-semibold text-slate-900">Catat Mutasi Lokasi</h3>
            <form method="POST" action="{{ route('inventaris.mutasi.store', $aset) }}" class="space-y-3">
                @csrf
                @include('master.partials.kesalahan-validasi')
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <label for="lokasi_tujuan" class="mb-1 block text-xs font-medium text-slate-500">Lokasi Tujuan</label>
                        <input id="lokasi_tujuan" name="lokasi_tujuan" type="text" maxlength="100" required value="{{ old('lokasi_tujuan') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="penanggung_jawab_tujuan" class="mb-1 block text-xs font-medium text-slate-500">Penanggung Jawab Baru</label>
                        <input id="penanggung_jawab_tujuan" name="penanggung_jawab_tujuan" type="text" maxlength="100" value="{{ old('penanggung_jawab_tujuan', $aset->penanggung_jawab) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="tanggal" class="mb-1 block text-xs font-medium text-slate-500">Tanggal</label>
                        <input id="tanggal" name="tanggal" type="date" required value="{{ old('tanggal', now()->toDateString()) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="keterangan" class="mb-1 block text-xs font-medium text-slate-500">Keterangan</label>
                        <input id="keterangan" name="keterangan" type="text" maxlength="255" value="{{ old('keterangan') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Simpan Mutasi</button>
            </form>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-5 py-4"><h3 class="text-sm font-semibold text-slate-900">Riwayat Mutasi</h3></div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-2">Tanggal</th>
                            <th class="px-5 py-2">Lokasi Asal</th>
                            <th class="px-5 py-2">Lokasi Tujuan</th>
                            <th class="px-5 py-2">Penanggung Jawab</th>
                            <th class="px-5 py-2">Keterangan</th>
                            <th class="px-5 py-2">Petugas</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($aset->mutasi as $item)
                            <tr>
                                <td class="px-5 py-2 text-slate-600">{{ $item->tanggal?->format('d/m/Y') }}</td>
                                <td class="px-5 py-2 text-slate-600">{{ $item->lokasi_asal ?? '-' }}</td>
                                <td class="px-5 py-2 text-slate-700">{{ $item->lokasi_tujuan }}</td>
                                <td class="px-5 py-2 text-slate-600">{{ $item->penanggung_jawab_tujuan ?? '-' }}</td>
                                <td class="px-5 py-2 text-slate-600">{{ $item->keterangan ?? '-' }}</td>
                                <td class="px-5 py-2 text-slate-600">{{ $item->user?->name ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-6 text-center text-slate-500">Belum ada mutasi.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
