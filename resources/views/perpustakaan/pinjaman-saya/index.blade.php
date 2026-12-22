@extends('layouts.app')

@section('judul', 'Pinjaman Saya')

@section('konten')
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <a href="{{ route('perpustakaan.katalog.index') }}" class="inline-flex items-center gap-1.5 text-sm text-slate-600 hover:text-slate-900">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                Kembali ke katalog
            </a>
            <a href="{{ route('perpustakaan.notifikasi.index') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0 1 18 14.2V11a6 6 0 1 0-12 0v3.2a2 2 0 0 1-.6 1.4L4 17h5m6 0a3 3 0 1 1-6 0"/></svg>
                Notifikasi
                @if (($notifikasiBelumDibaca ?? 0) > 0)
                    <span class="rounded-full bg-rose-600 px-1.5 py-0.5 text-[10px] font-bold text-white">{{ $notifikasiBelumDibaca }}</span>
                @endif
            </a>
        </div>

        @if ($anggota === null)
            <div class="rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm text-amber-800">
                Akun Anda belum terdaftar sebagai anggota perpustakaan. Hubungi pustakawan untuk pendaftaran.
            </div>
        @else
            <div class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="space-y-1">
                    <p class="text-xs uppercase tracking-wide text-slate-500">No. Anggota</p>
                    <div class="flex flex-wrap items-center gap-2">
                        <p class="font-mono text-lg font-bold text-slate-900">{{ $anggota->nomor_anggota }}</p>
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold
                            @class([
                                'bg-emerald-100 text-emerald-800' => $anggota->status_efektif === 'aktif',
                                'bg-rose-100 text-rose-800' => $anggota->status_efektif === 'blokir',
                                'bg-slate-100 text-slate-600' => $anggota->status_efektif === 'nonaktif',
                            ])">
                            {{ $anggota->label_status }}
                        </span>
                    </div>
                    <p class="text-xs text-slate-500">
                        Masa berlaku: {{ $anggota->masa_berlaku?->format('d/m/Y') ?? 'Selama aktif' }} &middot;
                        Denda Rp {{ number_format((float) $pengaturan->denda_per_hari, 0, ',', '.') }}/hari
                        (maks. Rp {{ number_format($pengaturan->denda_maksimal_efektif, 0, ',', '.') }}),
                        lama pinjam {{ $pengaturan->lama_pinjam_hari }} hari.
                    </p>
                    @if ($anggota->status_efektif === 'blokir' && $anggota->alasan_blokir)
                        <p class="text-xs font-semibold text-rose-700">Alasan blokir: {{ $anggota->alasan_blokir }}</p>
                    @endif
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    <div class="rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-right">
                        <p class="text-[11px] text-slate-500">Denda Belum Lunas</p>
                        <p class="text-sm font-bold {{ ($totalDendaBelumLunas ?? 0) > 0 ? 'text-rose-700' : 'text-emerald-700' }}">
                            Rp {{ number_format((float) ($totalDendaBelumLunas ?? 0), 0, ',', '.') }}
                        </p>
                    </div>
                    <a href="{{ route('perpustakaan.kartu-saya') }}" target="_blank" class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2M6 14h12v8H6z"/></svg>
                        Cetak Kartu Anggota (PDF)
                    </a>
                </div>
            </div>

            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-5 py-3">
                    <h2 class="text-sm font-semibold text-slate-900">Riwayat &amp; Pinjaman Aktif</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[740px] text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-5 py-3">Buku &amp; Eksemplar</th>
                                <th class="px-5 py-3">Tanggal Pinjam</th>
                                <th class="px-5 py-3">Jatuh Tempo</th>
                                <th class="px-5 py-3">Tanggal Kembali</th>
                                <th class="px-5 py-3">Status</th>
                                <th class="px-5 py-3">Denda</th>
                                <th class="px-5 py-3 text-right">Bukti</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($peminjaman as $item)
                                <tr>
                                    <td class="px-5 py-3">
                                        <p class="font-medium text-slate-800">{{ $item->buku?->judul }}</p>
                                        @if ($item->eksemplar)
                                            <p class="font-mono text-xs text-indigo-700">{{ $item->eksemplar->kode_inventaris }}</p>
                                        @endif
                                        @if ($item->jumlah_perpanjangan > 0)
                                            <p class="text-[11px] text-slate-500">Diperpanjang {{ $item->jumlah_perpanjangan }}x</p>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3 text-slate-600">{{ $item->tanggal_pinjam?->format('d/m/Y') }}</td>
                                    <td class="px-5 py-3 text-slate-600">{{ $item->jatuh_tempo?->format('d/m/Y') }}</td>
                                    <td class="px-5 py-3 text-slate-600">{{ $item->tanggal_kembali?->format('d/m/Y') ?? '-' }}</td>
                                    <td class="px-5 py-3">
                                        <span class="rounded-full px-2 py-0.5 text-xs font-semibold
                                            @class([
                                                'bg-emerald-100 text-emerald-800' => $item->label_status === 'Dipinjam',
                                                'bg-amber-100 text-amber-800' => $item->label_status === 'Terlambat',
                                                'bg-slate-100 text-slate-600' => $item->label_status === 'Dikembalikan',
                                            ])">
                                            {{ $item->label_status }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3 text-xs text-slate-700">
                                        @if ($item->status === 'dikembalikan')
                                            @if ((float) $item->denda > 0)
                                                <p class="font-semibold">Rp {{ number_format((float) $item->denda, 0, ',', '.') }}</p>
                                                <p class="text-[11px] {{ $item->sisa_denda > 0 ? 'text-rose-700' : 'text-emerald-700' }}">
                                                    {{ $item->label_status_denda }}
                                                    @if ($item->sisa_denda > 0)
                                                        (sisa Rp {{ number_format($item->sisa_denda, 0, ',', '.') }})
                                                    @endif
                                                </p>
                                            @else
                                                Rp 0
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
                                    <td class="px-5 py-3 text-right">
                                        <div class="flex flex-wrap justify-end gap-1.5">
                                            @if ($item->status === 'dikembalikan')
                                                <a href="{{ route('perpustakaan.peminjaman.bukti', ['peminjaman' => $item, 'jenis' => 'kembali']) }}" target="_blank" class="rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-[11px] font-medium text-emerald-800 hover:bg-emerald-100">Bukti Kembali</a>
                                                <a href="{{ route('perpustakaan.peminjaman.bukti', ['peminjaman' => $item, 'jenis' => 'kembali', 'unduh' => 1]) }}" class="rounded-lg border border-slate-300 bg-white px-2 py-1 text-[11px] font-medium text-slate-700 hover:bg-slate-100">PDF</a>
                                            @else
                                                <a href="{{ route('perpustakaan.peminjaman.bukti', ['peminjaman' => $item, 'jenis' => 'pinjam']) }}" target="_blank" class="rounded-lg border border-indigo-200 bg-indigo-50 px-2.5 py-1 text-[11px] font-medium text-indigo-800 hover:bg-indigo-100">Bukti Pinjam</a>
                                                <a href="{{ route('perpustakaan.peminjaman.bukti', ['peminjaman' => $item, 'jenis' => 'pinjam', 'unduh' => 1]) }}" class="rounded-lg border border-slate-300 bg-white px-2 py-1 text-[11px] font-medium text-slate-700 hover:bg-slate-100">PDF</a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="px-5 py-10 text-center text-slate-500">Belum ada pinjaman.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                {{ $peminjaman->links() }}
            </div>

            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-5 py-3">
                    <h2 class="text-sm font-semibold text-slate-900">Reservasi Saya</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[640px] text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-5 py-3">Buku</th>
                                <th class="px-5 py-3">Urutan</th>
                                <th class="px-5 py-3">Batas Ambil</th>
                                <th class="px-5 py-3">Status</th>
                                <th class="px-5 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($reservasi ?? collect() as $rsv)
                                <tr>
                                    <td class="px-5 py-3 font-medium text-slate-800">{{ $rsv->buku?->judul }}</td>
                                    <td class="px-5 py-3 font-mono text-xs text-slate-600">{{ $rsv->urutan_antrean ? '#'.$rsv->urutan_antrean : '-' }}</td>
                                    <td class="px-5 py-3 text-xs text-slate-600">{{ $rsv->batas_ambil?->format('d/m/Y H:i') ?? '-' }}</td>
                                    <td class="px-5 py-3">
                                        <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold
                                            @class([
                                                'bg-amber-100 text-amber-800' => $rsv->status === 'menunggu',
                                                'bg-emerald-100 text-emerald-800' => $rsv->status === 'tersedia',
                                                'bg-indigo-100 text-indigo-800' => $rsv->status === 'diambil',
                                                'bg-slate-100 text-slate-600' => in_array($rsv->status, ['batal', 'kedaluwarsa'], true),
                                            ])">
                                            {{ $rsv->label_status }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3 text-right">
                                        @if (in_array($rsv->status, ['menunggu', 'tersedia'], true))
                                            <form method="POST" action="{{ route('perpustakaan.reservasi.batal-saya', $rsv) }}" onsubmit="return confirm('Batalkan reservasi ini?');">
                                                @csrf
                                                <button type="submit" class="rounded-lg border border-rose-200 px-3 py-1 text-xs font-medium text-rose-700 hover:bg-rose-50">Batalkan</button>
                                            </form>
                                        @else
                                            <span class="text-xs text-slate-400">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-5 py-8 text-center text-slate-500">Belum ada reservasi buku.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @if (($pembayaranDenda ?? collect())->isNotEmpty())
                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-100 px-5 py-3">
                        <h2 class="text-sm font-semibold text-slate-900">Riwayat Pembayaran Denda Saya</h2>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[540px] text-left text-sm">
                            <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th class="px-5 py-3">Tanggal</th>
                                    <th class="px-5 py-3">Buku</th>
                                    <th class="px-5 py-3">Metode</th>
                                    <th class="px-5 py-3 text-right">Nominal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($pembayaranDenda as $bayar)
                                    <tr>
                                        <td class="px-5 py-3 text-xs text-slate-600">{{ $bayar->tanggal_bayar?->format('d/m/Y') }}</td>
                                        <td class="px-5 py-3 font-medium text-slate-800">{{ $bayar->peminjaman?->buku?->judul ?? '-' }}</td>
                                        <td class="px-5 py-3 text-xs text-slate-600">{{ $bayar->label_metode }}</td>
                                        <td class="px-5 py-3 text-right font-semibold text-emerald-700">Rp {{ number_format((float) $bayar->jumlah, 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        @endif
    </div>
@endsection
