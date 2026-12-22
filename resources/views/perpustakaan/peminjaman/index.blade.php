@extends('layouts.app')

@section('judul', 'Sirkulasi & Peminjaman')

@section('konten')
    <div class="space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <form method="GET" action="{{ route('perpustakaan.peminjaman.index') }}" class="flex flex-wrap items-end gap-2">
                <div>
                    <label for="q" class="mb-1 block text-xs font-medium text-slate-500">Cari</label>
                    <input id="q" name="q" type="search" value="{{ $filter['q'] }}" placeholder="Judul, kode inventaris, no. anggota" class="w-60 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="status" class="mb-1 block text-xs font-medium text-slate-500">Status</label>
                    <select id="status" name="status" class="w-40 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua</option>
                        <option value="aktif" @selected($filter['status'] === 'aktif')>Masih Dipinjam</option>
                        <option value="terlambat" @selected($filter['status'] === 'terlambat')>Terlambat</option>
                        <option value="dikembalikan" @selected($filter['status'] === 'dikembalikan')>Dikembalikan</option>
                    </select>
                </div>
                <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Tampilkan</button>
            </form>

            <div class="flex flex-wrap gap-2">
                <a href="{{ route('perpustakaan.reservasi.index') }}" class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Antrean Reservasi</a>
                <a href="{{ route('perpustakaan.denda.index') }}" class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Denda &amp; Blokir</a>
                <a href="{{ route('perpustakaan.peminjaman.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Catat Peminjaman</a>
            </div>
        </div>

        <p class="text-xs text-slate-500">
            Denda Rp {{ number_format((float) $pengaturan->denda_per_hari, 0, ',', '.') }}/hari
            (maks. Rp {{ number_format($pengaturan->denda_maksimal_efektif, 0, ',', '.') }}) &middot;
            Batas {{ $pengaturan->maks_pinjam }} buku &middot;
            Lama pinjam {{ $pengaturan->lama_pinjam_hari }} hari &middot;
            Maks. perpanjangan {{ $pengaturan->maks_perpanjangan_efektif }}x.
        </p>

        @include('master.partials.kesalahan-validasi')

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[900px] text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Anggota</th>
                            <th class="px-5 py-3">Buku &amp; Eksemplar</th>
                            <th class="px-5 py-3">Pinjam / Tempo</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3">Denda</th>
                            <th class="px-5 py-3">Petugas</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($peminjaman as $item)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3">
                                    <p class="font-medium text-slate-800">{{ $item->anggota?->nama }}</p>
                                    <p class="font-mono text-xs text-slate-500">{{ $item->anggota?->nomor_anggota }}</p>
                                    @if ($item->anggota?->status_efektif === 'blokir')
                                        <span class="mt-0.5 inline-block rounded-full bg-rose-100 px-2 py-0.5 text-[10px] font-semibold text-rose-700">Diblokir</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    <p class="font-medium text-slate-800">{{ $item->buku?->judul }}</p>
                                    @if ($item->eksemplar)
                                        <p class="font-mono text-xs text-indigo-700">{{ $item->eksemplar->kode_inventaris }}</p>
                                    @endif
                                    @if ($item->catatan)
                                        <p class="mt-0.5 text-xs text-slate-500">{{ $item->catatan }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-xs text-slate-600">
                                    <p>Pinjam: <span class="font-medium text-slate-800">{{ $item->tanggal_pinjam?->format('d/m/Y') }}</span></p>
                                    <p>Tempo: <span class="font-medium text-slate-800">{{ $item->jatuh_tempo?->format('d/m/Y') }}</span></p>
                                    @if ($item->jumlah_perpanjangan > 0)
                                        <p class="text-indigo-700">Diperpanjang {{ $item->jumlah_perpanjangan }}x</p>
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    <span class="rounded-full px-2 py-0.5 text-xs font-semibold
                                        @class([
                                            'bg-emerald-100 text-emerald-800' => $item->label_status === 'Dipinjam',
                                            'bg-amber-100 text-amber-800' => $item->label_status === 'Terlambat',
                                            'bg-slate-100 text-slate-600' => $item->label_status === 'Dikembalikan',
                                        ])">
                                        {{ $item->label_status }}
                                    </span>
                                    @if ($item->status === 'dikembalikan' && ($item->kondisi_kembali ?? 'baik') !== 'baik')
                                        <p class="mt-1 text-xs font-semibold text-rose-700">Kondisi: {{ $item->label_kondisi_kembali }}</p>
                                    @endif
                                    @if ($item->hari_terlambat > 0)
                                        <p class="mt-1 text-xs text-rose-600">{{ $item->hari_terlambat }} hari lewat</p>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-xs text-slate-700">
                                    @if ($item->status === 'dikembalikan')
                                        @if ((float) $item->denda > 0)
                                            <p class="font-semibold">Rp {{ number_format((float) $item->denda, 0, ',', '.') }}</p>
                                            <span class="mt-0.5 inline-block rounded-full px-2 py-0.5 text-[10px] font-semibold
                                                @class([
                                                    'bg-emerald-100 text-emerald-800' => in_array($item->status_denda, ['lunas', 'dibebaskan'], true),
                                                    'bg-amber-100 text-amber-800' => $item->status_denda === 'sebagian',
                                                    'bg-rose-100 text-rose-800' => $item->status_denda === 'belum_lunas',
                                                ])">
                                                {{ $item->label_status_denda }}
                                            </span>
                                        @else
                                            -
                                        @endif
                                    @elseif ($item->hari_terlambat > 0)
                                        @php
                                            $estimasi = min(
                                                $item->hari_terlambat * (float) $pengaturan->denda_per_hari,
                                                $pengaturan->denda_maksimal_efektif > 0 ? $pengaturan->denda_maksimal_efektif : PHP_FLOAT_MAX
                                            );
                                        @endphp
                                        <span class="font-medium text-rose-600">Est. Rp {{ number_format($estimasi, 0, ',', '.') }}</span>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-xs text-slate-600">
                                    <p>{{ $item->petugas?->name ?? '-' }}</p>
                                    @if ($item->petugasKembali)
                                        <p class="text-[11px] text-slate-500">Kembali: {{ $item->petugasKembali->name }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    <div class="flex flex-wrap items-start justify-end gap-1.5">
                                        @if ($item->status === 'dipinjam')
                                            <a href="{{ route('perpustakaan.peminjaman.bukti', ['peminjaman' => $item, 'jenis' => 'pinjam']) }}" target="_blank" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Bukti Pinjam</a>
                                            <a href="{{ route('perpustakaan.peminjaman.bukti', ['peminjaman' => $item, 'jenis' => 'pinjam', 'unduh' => 1]) }}" title="Unduh Bukti Peminjaman (PDF)" class="rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">PDF</a>
                                            <form method="POST" action="{{ route('perpustakaan.peminjaman.perpanjang', $item) }}" onsubmit="return confirm('Perpanjang jatuh tempo peminjaman ini?');">
                                                @csrf
                                                <button type="submit" class="rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-1.5 text-xs font-medium text-indigo-800 hover:bg-indigo-100">Perpanjang</button>
                                            </form>
                                            <details class="inline-block text-left">
                                                <summary class="cursor-pointer list-none rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-medium text-emerald-800 hover:bg-emerald-100">Kembalikan</summary>
                                                <form method="POST" action="{{ route('perpustakaan.peminjaman.kembalikan', $item) }}" class="mt-2 flex flex-col gap-2 rounded-xl border border-slate-200 bg-slate-50 p-3 sm:min-w-[230px]">
                                                    @csrf
                                                    <label class="text-[11px] font-medium text-slate-600">Kondisi Eksemplar</label>
                                                    <select name="kondisi_kembali" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                                                        @foreach (\App\Models\Peminjaman::KONDISI_KEMBALI as $kunci => $label)
                                                            <option value="{{ $kunci }}">{{ $label }}</option>
                                                        @endforeach
                                                    </select>
                                                    <input name="catatan" type="text" maxlength="255" placeholder="Catatan kerusakan/hilang (opsional)" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                                                    <button type="submit" class="rounded-lg bg-emerald-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-800">Simpan Pengembalian</button>
                                                </form>
                                            </details>
                                        @else
                                            <div class="text-right text-xs text-slate-500">
                                                <p>{{ $item->tanggal_kembali?->format('d/m/Y') }}</p>
                                                <div class="mt-1 flex flex-wrap justify-end gap-1.5">
                                                    <a href="{{ route('perpustakaan.peminjaman.bukti', ['peminjaman' => $item, 'jenis' => 'pinjam']) }}" target="_blank" class="rounded-lg border border-slate-300 bg-white px-2 py-1 text-[11px] font-medium text-slate-700 hover:bg-slate-100">Bukti Pinjam</a>
                                                    <a href="{{ route('perpustakaan.peminjaman.bukti', ['peminjaman' => $item, 'jenis' => 'kembali']) }}" target="_blank" class="rounded-lg border border-emerald-200 bg-emerald-50 px-2 py-1 text-[11px] font-medium text-emerald-800 hover:bg-emerald-100">Bukti Kembali</a>
                                                    <a href="{{ route('perpustakaan.peminjaman.bukti', ['peminjaman' => $item, 'jenis' => 'kembali', 'unduh' => 1]) }}" title="Unduh Bukti Pengembalian (PDF)" class="rounded-lg border border-slate-300 bg-white px-2 py-1 text-[11px] font-medium text-slate-700 hover:bg-slate-100">PDF</a>
                                                </div>
                                                @if ($item->sisa_denda > 0)
                                                    <a href="{{ route('perpustakaan.denda.index') }}" class="mt-1 inline-block font-semibold text-indigo-700 hover:underline">Kelola Denda</a>
                                                @endif
                                            </div>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-5 py-10 text-center text-slate-500">Belum ada peminjaman pada filter ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $peminjaman->links() }}
        </div>
    </div>
@endsection
