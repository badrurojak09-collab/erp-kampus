@extends('layouts.app')

@section('judul', 'Informasi Mutu')

@section('konten')
    <div class="mb-5 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900">
        <p class="font-semibold">Informasi Mutu</p>
        <p class="mt-1 text-xs text-emerald-800">Dokumen mutu yang berlaku dan ringkasan akreditasi program studi.</p>
    </div>

    <div class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <h2 class="text-sm font-semibold text-slate-900">Akreditasi Institusi</h2>
        <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-3">
            <div><dt class="text-slate-500">Peringkat</dt><dd class="font-semibold text-slate-900">{{ $institusi->peringkat ?? '-' }}</dd></div>
            <div><dt class="text-slate-500">Lembaga</dt><dd class="text-slate-800">{{ $institusi->lembaga ?? '-' }}</dd></div>
            <div><dt class="text-slate-500">Masa Berlaku</dt><dd class="text-slate-800">{{ $institusi->masa_berlaku_akhir?->format('d/m/Y') ?? '-' }}</dd></div>
        </dl>
    </div>

    <div class="mb-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="text-sm font-semibold text-slate-900">Ringkasan Akreditasi Program Studi</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="tabel-kartu min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Program Studi</th>
                        <th class="px-5 py-3">Peringkat</th>
                        <th class="px-5 py-3">Lembaga</th>
                        <th class="px-5 py-3">Masa Berlaku</th>
                        <th class="px-5 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($akreditasiProdi as $prodi)
                        <tr>
                            <td class="tabel-kartu-judul px-5 py-3 font-medium text-slate-800">{{ $prodi->nama_lengkap }}</td>
                            <td class="px-5 py-3 text-slate-600" data-label="Peringkat">{{ $prodi->akreditasiTerbaru?->peringkat ?? '-' }}</td>
                            <td class="px-5 py-3 text-slate-600" data-label="Lembaga">{{ $prodi->akreditasiTerbaru?->lembaga ?? '-' }}</td>
                            <td class="px-5 py-3 text-slate-600" data-label="Masa Berlaku">{{ $prodi->akreditasiTerbaru?->masa_berlaku_akhir?->format('d/m/Y') ?? '-' }}</td>
                            <td class="px-5 py-3" data-label="Status">
                                @if ($prodi->akreditasiTerbaru)
                                    <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $prodi->akreditasiTerbaru->kelas_peringatan }}">{{ $prodi->akreditasiTerbaru->label_peringatan }}</span>
                                @else
                                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-600">Belum Ada Data</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-6 text-center text-slate-500">Belum ada data program studi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="text-sm font-semibold text-slate-900">Dokumen Mutu Berlaku</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="tabel-kartu min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Kode</th>
                        <th class="px-5 py-3">Judul</th>
                        <th class="px-5 py-3">Jenis</th>
                        <th class="px-5 py-3">Versi</th>
                        <th class="px-5 py-3">Program Studi</th>
                        <th class="px-5 py-3">Tanggal Terbit</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($dokumen as $item)
                        <tr>
                            <td class="px-5 py-3 font-mono text-xs text-slate-600" data-label="Kode">{{ $item->kode ?? '-' }}</td>
                            <td class="tabel-kartu-judul px-5 py-3 font-medium text-slate-800">{{ $item->judul }}</td>
                            <td class="px-5 py-3 text-slate-600" data-label="Jenis">{{ $item->label_jenis }}</td>
                            <td class="px-5 py-3 text-slate-600" data-label="Versi">{{ $item->versi ?? '-' }}</td>
                            <td class="px-5 py-3 text-slate-600" data-label="Program Studi">{{ $item->prodi?->nama_lengkap ?? 'Institusi' }}</td>
                            <td class="px-5 py-3 text-slate-600" data-label="Tanggal Terbit">{{ $item->tanggal_terbit?->format('d/m/Y') ?? $item->tahun ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-6 text-center text-slate-500">Belum ada dokumen mutu berlaku.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
