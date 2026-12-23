@extends('layouts.app')

@section('judul', 'Laporan Mahasiswa Pindahan')

@section('konten')
    @include('siakad.pindahan._gaya-tabel-kartu')

    @php
        $queryFilter = array_filter($filter, fn ($nilai) => $nilai !== null && $nilai !== '');
    @endphp

    <div class="space-y-4">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">Laporan Mahasiswa Pindahan</h2>
                <p class="text-sm text-slate-500">{{ $keteranganFilter }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('pindahan.laporan.ekspor.xlsx', $queryFilter) }}" class="rounded-lg bg-emerald-700 px-3 py-2 text-xs font-semibold text-white hover:bg-emerald-800">Ekspor Rekap Excel</a>
                <a href="{{ route('pindahan.laporan.ekspor.csv', $queryFilter) }}" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-100">Ekspor Rekap CSV</a>
                <a href="{{ route('pindahan.laporan.pdf', $queryFilter) }}" target="_blank" class="rounded-lg border border-rose-300 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-800 hover:bg-rose-100">PDF Rekap</a>
                <a href="{{ route('pindahan.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-100">Mahasiswa Pindahan</a>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <form method="GET" action="{{ route('pindahan.laporan') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
                <div>
                    <label for="tahun_akademik_id" class="mb-1 block text-xs font-medium text-slate-500">Tahun Akademik</label>
                    <select id="tahun_akademik_id" name="tahun_akademik_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua</option>
                        @foreach ($tahunAkademik as $tahun)
                            <option value="{{ $tahun->id }}" @selected((int) ($filter['tahun_akademik_id'] ?? 0) === $tahun->id)>{{ $tahun->label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="prodi_id" class="mb-1 block text-xs font-medium text-slate-500">Program Studi</label>
                    @if ($bolehPilihProdi)
                        <select id="prodi_id" name="prodi_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            <option value="">Semua</option>
                            @foreach ($prodi as $item)
                                <option value="{{ $item->id }}" @selected((int) ($filter['prodi_id'] ?? 0) === $item->id)>{{ $item->nama }}</option>
                            @endforeach
                        </select>
                    @else
                        <input type="hidden" name="prodi_id" value="{{ $filter['prodi_id'] }}">
                        <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700">
                            {{ $prodi->first()?->nama ?? 'Program studi Anda' }}
                        </div>
                    @endif
                </div>
                <div>
                    <label for="status" class="mb-1 block text-xs font-medium text-slate-500">Status Pengajuan</label>
                    <select id="status" name="status" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua</option>
                        @foreach (\App\Models\MahasiswaPindahan::STATUS as $nilai => $label)
                            <option value="{{ $nilai }}" @selected(($filter['status'] ?? null) === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="tanggal_sk_dari" class="mb-1 block text-xs font-medium text-slate-500">Tanggal SK Dari</label>
                    <input id="tanggal_sk_dari" name="tanggal_sk_dari" type="date" value="{{ $filter['tanggal_sk_dari'] }}" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="tanggal_sk_sampai" class="mb-1 block text-xs font-medium text-slate-500">Tanggal SK Sampai</label>
                    <input id="tanggal_sk_sampai" name="tanggal_sk_sampai" type="date" value="{{ $filter['tanggal_sk_sampai'] }}" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                </div>
                <div class="flex items-end gap-2">
                    <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Tampilkan</button>
                    <a href="{{ route('pindahan.laporan') }}" class="px-2 py-2 text-sm text-slate-600 hover:text-slate-900">Reset</a>
                </div>
            </form>
        </div>

        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs uppercase tracking-wide text-slate-500">Total Pengajuan</p>
                <p class="mt-1 text-2xl font-bold text-slate-900">{{ $ringkasan['total_pengajuan'] }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs uppercase tracking-wide text-slate-500">Mahasiswa Disetujui</p>
                <p class="mt-1 text-2xl font-bold text-emerald-800">{{ $ringkasan['jumlah_mahasiswa_disetujui'] }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs uppercase tracking-wide text-slate-500">Total SKS Diakui</p>
                <p class="mt-1 text-2xl font-bold text-indigo-800">{{ $ringkasan['total_sks_diakui'] }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs uppercase tracking-wide text-slate-500">Jumlah per Status</p>
                <div class="mt-2 flex flex-wrap gap-1.5 text-xs">
                    @foreach (\App\Models\MahasiswaPindahan::STATUS as $nilai => $label)
                        <span class="rounded-full bg-slate-100 px-2 py-1 text-slate-700">{{ $label }}: <strong>{{ $ringkasan['per_status'][$nilai] ?? 0 }}</strong></span>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-5 py-4">
                <h3 class="text-sm font-semibold text-slate-900">Daftar Pengajuan Mahasiswa Pindahan</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="tabel-kartu min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Nama</th>
                            <th class="px-4 py-3">NIM Baru</th>
                            <th class="px-4 py-3">Prodi</th>
                            <th class="px-4 py-3">Kampus Asal</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Tanggal SK</th>
                            <th class="px-4 py-3">Baris Konversi</th>
                            <th class="px-4 py-3">Total SKS</th>
                            <th class="px-4 py-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($pengajuan as $baris)
                            <tr>
                                <td class="tabel-kartu-judul px-4 py-3">
                                    <p class="font-medium text-slate-800">{{ $baris->nama }}</p>
                                    <p class="text-xs text-slate-500">{{ $baris->nim_asal }} &middot; {{ $baris->tahunAkademik?->label ?? '-' }}</p>
                                </td>
                                <td class="px-4 py-3 text-slate-700" data-label="NIM Baru">{{ $baris->mahasiswa?->nim ?? '-' }}</td>
                                <td class="px-4 py-3 text-slate-700" data-label="Prodi">{{ $baris->prodi?->nama ?? '-' }}</td>
                                <td class="px-4 py-3 text-slate-700" data-label="Kampus Asal">
                                    {{ $baris->perguruan_tinggi_asal }}
                                    <span class="block text-xs text-slate-500">{{ $baris->prodi_asal }}</span>
                                </td>
                                <td class="px-4 py-3" data-label="Status">
                                    <span @class([
                                        'inline-block rounded-full px-2.5 py-1 text-xs font-semibold',
                                        'bg-slate-100 text-slate-700' => $baris->status === 'draft',
                                        'bg-amber-100 text-amber-800' => $baris->status === 'menunggu',
                                        'bg-sky-100 text-sky-800' => $baris->status === 'diverifikasi',
                                        'bg-emerald-100 text-emerald-800' => $baris->status === 'disetujui',
                                        'bg-rose-100 text-rose-800' => $baris->status === 'ditolak',
                                    ])>{{ $baris->label_status }}</span>
                                </td>
                                <td class="px-4 py-3 text-slate-700" data-label="Tanggal SK">
                                    {{ $baris->tanggal_sk?->format('d/m/Y') ?? '-' }}
                                    @if ($baris->nomor_sk)
                                        <span class="block text-xs text-slate-500">{{ $baris->nomor_sk }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-slate-700" data-label="Baris Konversi">{{ $baris->konversi_count ?? 0 }}</td>
                                <td class="px-4 py-3 font-semibold text-slate-800" data-label="Total SKS">{{ $baris->total_sks_diakui }}</td>
                                <td class="tabel-kartu-aksi px-4 py-3" data-label="Aksi">
                                    <div class="flex flex-wrap gap-1.5">
                                        <a href="{{ route('pindahan.show', $baris) }}" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Detail</a>
                                        <a href="{{ route('pindahan.konversi.index', $baris) }}" class="rounded-lg border border-indigo-300 bg-indigo-50 px-2.5 py-1.5 text-xs font-medium text-indigo-800 hover:bg-indigo-100">Konversi</a>
                                        <a href="{{ route('pindahan.konversi.ekspor.xlsx', $baris) }}" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">XLSX</a>
                                        <a href="{{ route('pindahan.konversi.ekspor.csv', $baris) }}" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">CSV</a>
                                        @if ($baris->status === 'disetujui')
                                            <a href="{{ route('pindahan.konversi.pdf', $baris) }}" target="_blank" class="rounded-lg border border-emerald-300 bg-emerald-50 px-2.5 py-1.5 text-xs font-medium text-emerald-800 hover:bg-emerald-100">PDF</a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-5 py-10 text-center text-slate-500">Tidak ada pengajuan mahasiswa pindahan sesuai filter.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
