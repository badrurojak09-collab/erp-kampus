@extends('layouts.app')

@section('judul', 'Akreditasi '.$prodi->nama_lengkap)

@section('konten')
    @php
        $akreditasiTerbaru = $riwayat->first();
    @endphp

    <div class="mb-5 flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 class="text-base font-semibold text-slate-900">{{ $prodi->nama_lengkap }}</h2>
            <p class="text-xs text-slate-500">Detail riwayat akreditasi, persiapan reakreditasi, dan dokumen mutu program studi.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('akreditasi.prodi.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Daftar Prodi</a>
            <a href="{{ route('akreditasi.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Semua Akreditasi</a>
            @if ($bisaKelola)
                <a href="{{ route('akreditasi.prodi.create') }}" class="rounded-lg bg-indigo-600 px-3 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Tambah Riwayat Akreditasi</a>
            @endif
        </div>
    </div>

    <div class="mb-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Status Akreditasi Terbaru</p>
        @if ($akreditasiTerbaru)
            <div class="mt-2 flex flex-wrap items-center gap-3">
                <p class="text-2xl font-bold text-slate-900">{{ $akreditasiTerbaru->peringkat }}</p>
                <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $akreditasiTerbaru->kelas_peringatan }}">{{ $akreditasiTerbaru->label_peringatan }}</span>
            </div>
            <p class="mt-2 text-sm text-slate-600">
                {{ $akreditasiTerbaru->lembaga }} &middot; SK {{ $akreditasiTerbaru->nomor_sk }} &middot; berlaku sampai {{ $akreditasiTerbaru->masa_berlaku_akhir?->format('d/m/Y') }}
                @if ($akreditasiTerbaru->sisa_hari !== null)
                    ({{ $akreditasiTerbaru->sisa_hari >= 0 ? 'sisa '.$akreditasiTerbaru->sisa_hari.' hari' : 'lewat '.abs($akreditasiTerbaru->sisa_hari).' hari' }})
                @endif
            </p>
            @if ($akreditasiTerbaru->dasar_hukum)
                <p class="mt-1 text-xs text-slate-500">Rujukan: {{ $akreditasiTerbaru->dasar_hukum }}</p>
            @endif
            @if ($akreditasiTerbaru->file_sk)
                <a href="{{ asset('uploads/'.$akreditasiTerbaru->file_sk) }}" target="_blank" class="mt-2 inline-block text-sm font-medium text-indigo-700 hover:underline">Unduh SK terbaru</a>
            @endif
        @else
            <p class="mt-2 text-sm text-slate-500">Belum ada data akreditasi untuk prodi ini.</p>
        @endif
    </div>

    <div class="mb-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-5 py-4">
            <h3 class="text-sm font-semibold text-slate-900">Riwayat Akreditasi</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Peringkat</th>
                        <th class="px-5 py-3">Lembaga</th>
                        <th class="px-5 py-3">Nomor SK</th>
                        <th class="px-5 py-3">Tanggal SK</th>
                        <th class="px-5 py-3">Masa Berlaku</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3">Berkas</th>
                        @if ($bisaKelola)
                            <th class="px-5 py-3 text-right">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($riwayat as $item)
                        <tr>
                            <td class="px-5 py-3 font-medium text-slate-800">{{ $item->peringkat }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $item->lembaga }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $item->nomor_sk }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $item->tanggal_sk?->format('d/m/Y') }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $item->masa_berlaku_akhir?->format('d/m/Y') }}</td>
                            <td class="px-5 py-3"><span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $item->kelas_peringatan }}">{{ $item->label_peringatan }}</span></td>
                            <td class="px-5 py-3 text-xs">
                                @if ($item->file_sk)
                                    <a href="{{ asset('uploads/'.$item->file_sk) }}" target="_blank" class="text-indigo-700 hover:underline">Unduh</a>
                                @else
                                    -
                                @endif
                            </td>
                            @if ($bisaKelola)
                                <td class="px-5 py-3 text-right">
                                    <div class="flex justify-end gap-2">
                                        <a href="{{ route('akreditasi.prodi.edit', $item) }}" class="text-xs font-medium text-indigo-700 hover:underline">Ubah</a>
                                        <form method="POST" action="{{ route('akreditasi.prodi.destroy', $item) }}" onsubmit="return confirm('Hapus riwayat akreditasi ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs font-medium text-rose-700 hover:underline">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="{{ $bisaKelola ? 8 : 7 }}" class="px-5 py-6 text-center text-slate-500">Belum ada riwayat akreditasi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mb-6">
        <h3 class="mb-3 text-base font-semibold text-slate-900">Persiapan Reakreditasi</h3>
        @include('pmb.akreditasi._persiapan', ['prodiId' => $prodi->id, 'persiapan' => $persiapan, 'bisaKelola' => $bisaKelola])
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
            <h3 class="text-sm font-semibold text-slate-900">Dokumen Mutu Program Studi</h3>
            <a href="{{ route('spmi.dokumen.index') }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-800">Semua dokumen</a>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Kode</th>
                        <th class="px-5 py-3">Judul</th>
                        <th class="px-5 py-3">Jenis</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3">Tahun</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($dokumenMutu as $dokumen)
                        <tr>
                            <td class="px-5 py-3 font-mono text-xs text-slate-600">{{ $dokumen->kode ?? '-' }}</td>
                            <td class="px-5 py-3 font-medium text-slate-800">{{ $dokumen->judul }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $dokumen->label_jenis }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $dokumen->label_status }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $dokumen->tahun ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-6 text-center text-slate-500">Belum ada dokumen mutu untuk prodi ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
