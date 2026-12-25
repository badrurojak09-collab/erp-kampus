@extends('layouts.cetak')

@php
    $sistem = \App\Models\PengaturanSistem::aktif();
    $dok = $sistem->dokumenConfig();
@endphp

@section('judul', 'Invoice '.$tagihan->nomor)

@section('jenis', 'keuangan')

@section('konten')
    @php
        $tpl = $dok['templat_keuangan'];
        $mahasiswa = $tagihan->mahasiswa;
        $nominal = (float) $tagihan->nominal;
        $potongan = (float) $tagihan->potongan;
        $denda = $tagihan->dendaTerhitung();
        $total = $tagihan->total();
        $dibayar = $tagihan->totalDibayar();
        $sisa = $tagihan->sisa();
    @endphp

    @include('partials.kop', ['kopSistem' => $sistem, 'dok' => $dok])

    @php
        $qrisConfig = $sistem->qrisConfig();
    @endphp

    <div class="{{ $tpl === 'klasik_kotak' ? 'kwitansi-kotak' : '' }}">
        <div class="{{ $tpl === 'klasik_kotak' ? 'kwitansi-kotak-dalam' : '' }}">
            <table class="keuangan-kepala">
                <tr>
                    <td>
                        <p class="keuangan-subjudul">Tagihan Mahasiswa</p>
                        <h1 class="keuangan-judul">Invoice / Tagihan</h1>
                    </td>
                    <td class="keuangan-nomor">
                        <p class="label">Nomor Tagihan</p>
                        <p class="nomor">{{ $tagihan->nomor }}</p>
                        <p class="tanggal">Status: <strong>{{ $tagihan->label_status }}</strong></p>
                    </td>
                </tr>
            </table>

            <table class="tabel-identitas" style="font-size:9pt">
                <tr>
                    <td class="label" style="width:22%">Nama Mahasiswa</td>
                    <td class="titik">:</td>
                    <td><strong>{{ $mahasiswa?->nama ?? '-' }}</strong></td>
                </tr>
                <tr>
                    <td class="label">NIM</td>
                    <td class="titik">:</td>
                    <td>{{ $mahasiswa?->nim ?? '-' }}</td>
                </tr>
                <tr>
                    <td class="label">Program Studi</td>
                    <td class="titik">:</td>
                    <td>{{ $mahasiswa?->prodi?->nama ?? '-' }}</td>
                </tr>
                <tr>
                    <td class="label">Tahun Akademik</td>
                    <td class="titik">:</td>
                    <td>{{ $tagihan->tahunAkademik?->label ?? '-' }}</td>
                </tr>
                <tr>
                    <td class="label">Tanggal Terbit</td>
                    <td class="titik">:</td>
                    <td>{{ $tagihan->created_at?->locale('id')->translatedFormat('d F Y') ?? '-' }}</td>
                </tr>
                <tr>
                    <td class="label">Jatuh Tempo</td>
                    <td class="titik">:</td>
                    <td>{{ $tagihan->jatuh_tempo?->locale('id')->translatedFormat('d F Y') ?? '-' }}</td>
                </tr>
            </table>

            <h2 class="bagian-judul">Rincian Tagihan</h2>
            <table class="tabel-data" style="font-size:8.8pt">
                <thead>
                    <tr>
                        <th style="width:6%">No</th>
                        <th>Deskripsi</th>
                        <th class="kanan" style="width:24%">Jumlah</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="tengah">1</td>
                        <td>
                            <strong>{{ $tagihan->jenisTagihan?->nama ?? 'Tagihan' }}</strong>
                            @if ($tagihan->tahunAkademik) &middot; {{ $tagihan->tahunAkademik->label }} @endif
                            @if ($tagihan->keterangan)<div class="teks-kecil">{{ $tagihan->keterangan }}</div>@endif
                        </td>
                        <td class="kanan">Rp {{ number_format($nominal, 0, ',', '.') }}</td>
                    </tr>
                    @if ($potongan > 0)
                        <tr>
                            <td class="tengah">2</td>
                            <td>Potongan beasiswa{{ $tagihan->beasiswa ? ' ('.$tagihan->beasiswa->nama.')' : '' }}</td>
                            <td class="kanan">- Rp {{ number_format($potongan, 0, ',', '.') }}</td>
                        </tr>
                    @endif
                    @if ($denda > 0)
                        <tr>
                            <td class="tengah">{{ $potongan > 0 ? 3 : 2 }}</td>
                            <td>Denda keterlambatan</td>
                            <td class="kanan">Rp {{ number_format($denda, 0, ',', '.') }}</td>
                        </tr>
                    @endif
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="2" class="kanan">Subtotal / Total Tagihan</td>
                        <td class="kanan">Rp {{ number_format($total, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td colspan="2" class="kanan">Sudah dibayar (terverifikasi)</td>
                        <td class="kanan">Rp {{ number_format($dibayar, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td colspan="2" class="kanan">Sisa Pembayaran</td>
                        <td class="kanan" style="font-size:11pt;color:var(--aksen-gelap)">Rp {{ number_format($sisa, 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>

            <table class="blok-bayar" style="font-size:8.4pt">
                <tr>
                    <td>
                        <p class="judul">Tujuan Pembayaran</p>
                        <p style="margin:0 0 3px">{{ config('dokumen.pembayaran.rekening', 'Rekening resmi kampus') }}:<br>
                            <strong>{{ $sistem->nama_institusi }}</strong></p>
                        <p style="margin:0 0 3px">Bank / VA / E-Wallet: <span class="teks-redup">sesuai instruksi admin keuangan</span></p>
                        <p style="margin:0">Cantumkan nomor tagihan <strong class="kode">{{ $tagihan->nomor }}</strong> pada berita transfer.</p>
                    </td>
                    <td>
                        @if ($qrisConfig['gambar_ada'] && $qrisConfig['gambar_url'])
                            <img src="{{ $qrisConfig['gambar_url'] }}" alt="QRIS" class="qris-img" style="max-width: 100px; max-height: 100px; display:block;margin:0 auto;">
                        @else
                            <div class="qris-tempat" style="height:48px;padding-top:12px">QRIS belum diatur<br><span class="teks-kecil">Hubungi bagian keuangan</span></div>
                        @endif
                        <p class="teks-kecil" style="margin:4px 0 0">Status tagihan: <strong>{{ $tagihan->label_status }}</strong> &middot; Sisa: Rp {{ number_format($sisa, 0, ',', '.') }}</p>
                    </td>
                </tr>
            </table>

            <div class="kotak kotak-tegas" style="font-size:8.6pt">
                <strong>Catatan:</strong> {{ $tagihan->keterangan ?: config('dokumen.pembayaran.catatan') }}
            </div>

            @if ($nominal > 0)
                <div class="terbilang" style="font-size:8.6pt">Terbilang: <strong>{{ \App\Support\Terbilang::rupiah($sisa) }}</strong></div>
            @endif

            <table class="kwitansi-kaki">
                <tr>
                    <td class="catatan">
                        Invoice ini dibuat secara elektronik oleh {{ $sistem->nama_institusi }}.
                        <br>Dicetak pada {{ now()->locale('id')->translatedFormat('d F Y H:i') }} WIB.
                    </td>
                    <td class="ttd">
                        <div>{{ now()->locale('id')->translatedFormat('d F Y') }}</div>
                        <div class="jabatan">Bagian Keuangan</div>
                        <div class="ruang"></div>
                        <div class="nama">{{ $sistem->nama_institusi }}</div>
                        <div class="jabatan">Petugas Keuangan</div>
                    </td>
                </tr>
            </table>
        </div>
    </div>
@endsection
