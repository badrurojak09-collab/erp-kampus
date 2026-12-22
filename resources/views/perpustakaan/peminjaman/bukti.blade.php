@extends('layouts.cetak')

@php
    $sistem = $sistem ?? \App\Models\PengaturanSistem::aktif();
    $dok = $dokumen ?? $sistem->dokumenConfig();
    $perpus = $perpustakaan ?? $sistem->perpustakaanConfig();
    $tpl = $dok['templat_keuangan'];
    $anggota = $peminjaman->anggota;
    $isKembali = $jenisBukti === 'kembali';
    $judulDokumen = $isKembali ? 'Bukti Pengembalian Buku' : 'Bukti Peminjaman Buku';
    $subjudulDokumen = $perpus['nama_perpustakaan'].' · '.($isKembali ? 'Tanda Terima Pengembalian' : 'Tanda Terima Peminjaman');
    $tanggalDokumen = $isKembali
        ? ($peminjaman->tanggal_kembali ?? now())
        : ($peminjaman->tanggal_pinjam ?? now());
    $dendaDihitung = (float) $peminjaman->denda;
    $dendaDibayar = (float) $peminjaman->denda_dibayar;
    $dendaDibebaskan = $peminjaman->denda_dibebaskan ? $dendaDihitung : 0.0;
    $sisaDenda = (float) $peminjaman->sisa_denda;
    $tarifDenda = (float) ($pengaturan->denda_per_hari ?? 0);
    $maksDenda = (float) ($pengaturan->denda_maksimal_efektif ?? 0);
    $estimasiDenda = 0.0;
    if (! $isKembali && $peminjaman->status === 'dipinjam' && $peminjaman->hari_terlambat > 0) {
        $estimasiDenda = $peminjaman->hari_terlambat * $tarifDenda;
        if ($maksDenda > 0) {
            $estimasiDenda = min($estimasiDenda, $maksDenda);
        }
    }
    $petugasTampil = $isKembali
        ? ($peminjaman->petugasKembali ?? $peminjaman->petugas)
        : $peminjaman->petugas;
@endphp

@section('judul', $judulDokumen.' '.$nomorBukti)

@section('jenis', 'keuangan')

@section('konten')
    @include('partials.kop', ['kopSistem' => $sistem, 'dok' => $dok])

    <div class="{{ $tpl === 'klasik_kotak' || $tpl === 'elegan_bingkai' ? 'kwitansi-kotak' : '' }}">
        <div class="{{ $tpl === 'klasik_kotak' ? 'kwitansi-kotak-dalam' : '' }}">
            <table class="keuangan-kepala">
                <tr>
                    <td>
                        <p class="keuangan-subjudul">{{ $subjudulDokumen }}</p>
                        <h1 class="keuangan-judul">{{ $judulDokumen }}</h1>
                    </td>
                    <td class="keuangan-nomor">
                        <p class="label">Nomor Bukti</p>
                        <p class="nomor">{{ $nomorBukti }}</p>
                        <p class="tanggal">{{ $tanggalDokumen->locale('id')->translatedFormat('d F Y') }}</p>
                    </td>
                </tr>
            </table>

            <p class="bagian-judul" style="margin-top:6px;">Identitas Anggota</p>
            @if ($tpl === 'modern_tabel')
                <table class="tabel-data" style="margin-top:4px;">
                    <thead>
                        <tr>
                            <th style="width:32%">Keterangan</th>
                            <th>Data Anggota</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="teks-redup">Nama Anggota</td>
                            <td class="tebal">{{ $anggota?->nama ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td class="teks-redup">Nomor Anggota</td>
                            <td class="kode">{{ $anggota?->nomor_anggota ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td class="teks-redup">Jenis / Identitas</td>
                            <td>{{ $anggota?->label_tipe ?? '-' }} &middot; <span class="kode">{{ $anggota?->identitas ?? '-' }}</span></td>
                        </tr>
                        <tr>
                            <td class="teks-redup">Program Studi / Unit</td>
                            <td>{{ $anggota?->unit ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td class="teks-redup">Status Keanggotaan</td>
                            <td>{{ $anggota?->label_status ?? '-' }}</td>
                        </tr>
                    </tbody>
                </table>
            @else
                <table class="kwitansi-baris" style="margin-top:2px;">
                    <tr>
                        <td class="label">Nama Anggota</td>
                        <td class="titik">:</td>
                        <td class="nilai">{{ $anggota?->nama ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="label">Nomor Anggota</td>
                        <td class="titik">:</td>
                        <td class="kode">{{ $anggota?->nomor_anggota ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="label">Jenis / NIM / NIDN / NIP</td>
                        <td class="titik">:</td>
                        <td>{{ $anggota?->label_tipe ?? '-' }} &middot; <span class="kode">{{ $anggota?->identitas ?? '-' }}</span></td>
                    </tr>
                    <tr>
                        <td class="label">Program Studi / Unit</td>
                        <td class="titik">:</td>
                        <td>{{ $anggota?->unit ?? '-' }}</td>
                    </tr>
                </table>
            @endif

            <p class="bagian-judul">Daftar Eksemplar</p>
            <table class="tabel-data">
                <thead>
                    <tr>
                        <th style="width:30px;" class="tengah">No</th>
                        <th style="width:110px;">Kode Inventaris</th>
                        <th>Judul Buku &amp; Pengarang</th>
                        <th style="width:82px;">Lokasi Rak</th>
                        @if ($isKembali)
                            <th style="width:74px;" class="tengah">Kondisi</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="tengah">1</td>
                        <td class="kode tebal">{{ $peminjaman->eksemplar?->kode_inventaris ?? '-' }}</td>
                        <td>
                            <span class="tebal">{{ $peminjaman->buku?->judul ?? '-' }}</span>
                            @if ($peminjaman->buku?->pengarang)
                                <br><span class="teks-kecil">{{ $peminjaman->buku->pengarang }}{{ $peminjaman->buku->tahun ? ' ('.$peminjaman->buku->tahun.')' : '' }}</span>
                            @endif
                        </td>
                        <td>{{ $peminjaman->eksemplar?->lokasi_rak ?? $peminjaman->buku?->lokasi_rak ?? '-' }}</td>
                        @if ($isKembali)
                            <td class="tengah tebal">{{ $peminjaman->label_kondisi_kembali }}</td>
                        @endif
                    </tr>
                </tbody>
            </table>

            <p class="bagian-judul">Rincian Transaksi &amp; Denda</p>
            <table class="tabel-identitas" style="font-size:9.1pt;">
                <tr>
                    <td class="label">Tanggal Pinjam</td>
                    <td class="titik">:</td>
                    <td>{{ $peminjaman->tanggal_pinjam?->locale('id')->translatedFormat('d F Y') ?? '-' }}</td>
                </tr>
                <tr>
                    <td class="label">Tanggal Jatuh Tempo</td>
                    <td class="titik">:</td>
                    <td class="teks-tebal">{{ $peminjaman->jatuh_tempo?->locale('id')->translatedFormat('d F Y') ?? '-' }}</td>
                </tr>
                @if ($peminjaman->jumlah_perpanjangan > 0)
                    <tr>
                        <td class="label">Perpanjangan</td>
                        <td class="titik">:</td>
                        <td>{{ $peminjaman->jumlah_perpanjangan }}x{{ $peminjaman->tanggal_perpanjangan_terakhir ? ' (terakhir '.$peminjaman->tanggal_perpanjangan_terakhir->locale('id')->translatedFormat('d F Y').')' : '' }}</td>
                    </tr>
                @endif
                @if ($isKembali)
                    <tr>
                        <td class="label">Tanggal Kembali</td>
                        <td class="titik">:</td>
                        <td class="teks-tebal">{{ $peminjaman->tanggal_kembali?->locale('id')->translatedFormat('d F Y') ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="label">Kondisi Eksemplar</td>
                        <td class="titik">:</td>
                        <td class="teks-tebal">{{ $peminjaman->label_kondisi_kembali }}</td>
                    </tr>
                    <tr>
                        <td class="label">Keterlambatan</td>
                        <td class="titik">:</td>
                        <td>{{ $peminjaman->hari_terlambat > 0 ? $peminjaman->hari_terlambat.' hari' : 'Tepat waktu' }}</td>
                    </tr>
                @else
                    <tr>
                        <td class="label">Status Transaksi</td>
                        <td class="titik">:</td>
                        <td class="teks-tebal">{{ $peminjaman->label_status }}{{ $peminjaman->hari_terlambat > 0 ? ' ('.$peminjaman->hari_terlambat.' hari lewat)' : '' }}</td>
                    </tr>
                    <tr>
                        <td class="label">Ketentuan Denda</td>
                        <td class="titik">:</td>
                        <td>
                            Rp {{ number_format($tarifDenda, 0, ',', '.') }}/hari
                            @if ($maksDenda > 0)
                                (maks. Rp {{ number_format($maksDenda, 0, ',', '.') }})
                            @endif
                        </td>
                    </tr>
                @endif
                @if ($peminjaman->catatan)
                    <tr>
                        <td class="label">Catatan</td>
                        <td class="titik">:</td>
                        <td>{{ $peminjaman->catatan }}</td>
                    </tr>
                @endif
            </table>

            @if ($isKembali)
                <table class="ringkasan" style="margin-top:8px;">
                    <tr>
                        <td>
                            <p class="label">Denda Dihitung</p>
                            <p class="nilai" style="font-size:11.5pt;">Rp {{ number_format($dendaDihitung, 0, ',', '.') }}</p>
                        </td>
                        <td>
                            <p class="label">Denda Dibayar</p>
                            <p class="nilai" style="font-size:11.5pt;">Rp {{ number_format($dendaDibayar, 0, ',', '.') }}</p>
                        </td>
                        <td>
                            <p class="label">Denda Dibebaskan</p>
                            <p class="nilai" style="font-size:11.5pt;">Rp {{ number_format($dendaDibebaskan, 0, ',', '.') }}</p>
                        </td>
                    </tr>
                </table>

                <div class="kwitansi-jumlah" style="margin-top:8px;">
                    <p class="label">Status &amp; Sisa Denda ({{ $peminjaman->label_status_denda }})</p>
                    <p class="angka" style="font-size:13pt;">Rp {{ number_format($sisaDenda, 0, ',', '.') }}</p>
                </div>

                @if ($peminjaman->denda_dibebaskan && $peminjaman->alasan_pembebasan_denda)
                    <div class="kotak kotak-tegas" style="font-size:8.5pt;">
                        <strong>Alasan Pembebasan Denda:</strong> {{ $peminjaman->alasan_pembebasan_denda }}
                        @if ($peminjaman->petugasBebasDenda)
                            <span class="teks-redup">(oleh {{ $peminjaman->petugasBebasDenda->name }})</span>
                        @endif
                    </div>
                @endif

                @if ($peminjaman->pembayaranDenda->isNotEmpty())
                    <table class="tabel-data" style="margin-top:8px; font-size:8.5pt;">
                        <thead>
                            <tr>
                                <th style="width:90px;">Tanggal Bayar</th>
                                <th style="width:100px;">Metode</th>
                                <th>Petugas / Catatan</th>
                                <th style="width:110px;" class="kanan">Nominal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($peminjaman->pembayaranDenda as $bayar)
                                <tr>
                                    <td>{{ $bayar->tanggal_bayar?->format('d/m/Y') ?? '-' }}</td>
                                    <td>{{ $bayar->label_metode }}</td>
                                    <td>{{ $bayar->penerima?->name ?? '-' }}{{ $bayar->catatan ? ' · '.$bayar->catatan : '' }}</td>
                                    <td class="kanan tebal">Rp {{ number_format((float) $bayar->jumlah, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            @else
                <div class="kwitansi-jumlah" style="margin-top:8px;">
                    <p class="label">{{ $estimasiDenda > 0 ? 'Estimasi Denda Berjalan' : 'Denda Saat Ini' }}</p>
                    <p class="angka" style="font-size:13pt;">Rp {{ number_format($dendaDihitung > 0 ? $dendaDihitung : $estimasiDenda, 0, ',', '.') }}</p>
                </div>
                <div class="kotak kotak-tegas" style="font-size:8.4pt;">
                    <strong>Perhatian:</strong> Harap mengembalikan eksemplar paling lambat pada tanggal jatuh tempo
                    <strong>{{ $peminjaman->jatuh_tempo?->locale('id')->translatedFormat('d F Y') ?? '-' }}</strong>
                    di {{ $perpus['nama_perpustakaan'] }}.
                </div>
            @endif

            <table class="ttd-ganda" style="margin-top:16px;">
                <tr>
                    <td>
                        <p class="ttd-tempat">&nbsp;</p>
                        <p class="ttd-jabatan">Peminjam / Anggota</p>
                        <div class="ttd-ruang" style="height:48px;"></div>
                        <p class="ttd-nama">{{ $anggota?->nama ?? '-' }}</p>
                        <p class="ttd-ket">{{ $anggota?->nomor_anggota ?? '-' }}</p>
                    </td>
                    <td>
                        <p class="ttd-tempat">{{ $tanggalDokumen->locale('id')->translatedFormat('d F Y') }}</p>
                        <p class="ttd-jabatan">Petugas {{ $perpus['nama_perpustakaan'] }}</p>
                        <div class="ttd-ruang" style="height:48px;"></div>
                        <p class="ttd-nama">{{ $petugasTampil?->name ?? $perpus['nama_kepala_pustakawan'] }}</p>
                        <p class="ttd-ket">Mengetahui: {{ $perpus['nama_kepala_pustakawan'] }}</p>
                    </td>
                </tr>
            </table>
        </div>
    </div>
@endsection
