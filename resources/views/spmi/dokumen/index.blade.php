@extends('layouts.app')

@section('judul', 'Dokumen &amp; Kebijakan Mutu')

@section('konten')
    <div class="space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <form method="GET" action="{{ route('spmi.dokumen.index') }}" class="flex flex-wrap items-end gap-2">
                <div>
                    <label for="q" class="mb-1 block text-xs font-medium text-slate-500">Cari</label>
                    <input id="q" name="q" type="search" value="{{ $filter['q'] }}" placeholder="Kode atau judul" class="w-48 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="jenis" class="mb-1 block text-xs font-medium text-slate-500">Jenis</label>
                    <select id="jenis" name="jenis" class="w-40 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua</option>
                        @foreach (\App\Models\SpmiDokumen::opsiJenis() as $nilai => $label)
                            <option value="{{ $nilai }}" @selected($filter['jenis'] === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="status" class="mb-1 block text-xs font-medium text-slate-500">Status</label>
                    <select id="status" name="status" class="w-36 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua</option>
                        @foreach (\App\Models\SpmiDokumen::opsiStatus() as $nilai => $label)
                            <option value="{{ $nilai }}" @selected($filter['status'] === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Tampilkan</button>
            </form>

            @if ($bisaKelola)
                <div class="flex gap-2">
                    <form method="POST" action="{{ route('spmi.sinkron-drive') }}" onsubmit="return confirm('Unggah dokumen lama yang belum ada di Google Drive?');">
                        @csrf
                        <button type="submit" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Sinkron Drive</button>
                    </form>
                    <a href="{{ route('spmi.dokumen.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Tambah Dokumen</a>
                </div>
            @endif
        </div>

        <div class="poles-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="tabel-kartu min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Kode</th>
                            <th class="px-5 py-3">Judul</th>
                            <th class="px-5 py-3">Jenis</th>
                            <th class="px-5 py-3">Versi</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3">Pemilik</th>
                            <th class="px-5 py-3">Program Studi</th>
                            <th class="px-5 py-3">Berkas</th>
                            @if ($bisaKelola)
                                <th class="px-5 py-3 text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($dokumen as $item)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3 font-mono text-xs text-slate-600" data-label="Kode">{{ $item->kode ?? '-' }}</td>
                                <td class="tabel-kartu-judul px-5 py-3">
                                    <p class="font-medium text-slate-800">{{ $item->judul }}</p>
                                    @if ($item->ringkasan)
                                        <p class="mt-0.5 text-xs text-slate-500">{{ \Illuminate\Support\Str::limit($item->ringkasan, 90) }}</p>
                                    @endif
                                    @if ($item->dasar_hukum)
                                        <p class="mt-0.5 text-xs text-slate-500">Rujukan: {{ $item->dasar_hukum }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-slate-600" data-label="Jenis">{{ $item->label_jenis }}</td>
                                <td class="px-5 py-3 text-slate-600" data-label="Versi">{{ $item->versi ?? '-' }}</td>
                                <td class="px-5 py-3" data-label="Status">
                                    <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $item->status === 'berlaku' ? 'bg-emerald-100 text-emerald-800' : ($item->status === 'draf' ? 'bg-slate-100 text-slate-600' : 'bg-amber-100 text-amber-800') }}">{{ $item->label_status }}</span>
                                </td>
                                <td class="px-5 py-3 text-slate-600" data-label="Pemilik">{{ $item->pemilik ?? '-' }}</td>
                                <td class="px-5 py-3 text-slate-600" data-label="Program Studi">{{ $item->prodi?->nama_lengkap ?? 'Institusi' }}</td>
                                <td class="px-5 py-3 text-xs" data-label="Berkas">
                                    @if ($item->file || $item->drive_url)
                                        <a href="{{ route('spmi.dokumen.unduh', $item) }}" class="font-medium text-indigo-700 hover:underline">Unduh</a>
                                        <p class="text-slate-500">{{ $item->penyimpanan === 'drive' ? 'Google Drive' : 'Lokal' }}</p>
                                    @else
                                        <span class="text-slate-500">-</span>
                                    @endif
                                </td>
                                @if ($bisaKelola)
                                    <td class="px-5 py-3 text-right" data-label="Aksi">
                                        <div class="flex justify-end gap-2">
                                            <a href="{{ route('spmi.dokumen.edit', $item) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Ubah</a>
                                            <form method="POST" action="{{ route('spmi.dokumen.destroy', $item) }}" onsubmit="return confirm('Hapus dokumen mutu ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="rounded-lg border border-rose-300 px-3 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-50">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="{{ $bisaKelola ? 9 : 8 }}" class="px-5 py-8 text-center text-slate-500">Belum ada dokumen mutu.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
