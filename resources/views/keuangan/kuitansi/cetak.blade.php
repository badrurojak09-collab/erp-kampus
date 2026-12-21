@extends('layouts.cetak')

@php
    $sistem = \App\Models\PengaturanSistem::aktif();
    $dok = $sistem->dokumenConfig();
@endphp

@section('judul', 'Kuitansi '.$kuitansi->nomor)

@section('jenis', 'keuangan')

@section('konten')
    @php
        $bayar = $kuitansi->pembayaran;
        $tagihan = $bayar?->tagihan;
        $mahasiswa = $tagihan?->mahasiswa;
        $nominal = (float) ($bayar?->nominal ?? 0);
        $tpl = $dok['templat_keuangan'];
    @endphp

    @include('partials.kop', ['kopSistem' => $sistem, 'dok' => $dok])

    <div class="{{ $tpl === 'klasik_kotak' ? 'kwitansi-kotak' : ($tpl === 'elegan_bingkai' ? 'kwitansi-kotak' : '') }}">
        <div class="{{ $tpl === 'klasik_kotak' ? 'kwitansi-kotak-dalam' : '' }}">
            <table class="keuangan-kepala">
                <tr>
                    <td>
                        <p class="keuangan-subjudul">{{ $tpl === 'modern_tabel' ? 'Tagihan Resmi' : 'Bukti Pembayaran Resmi' }}</p>
                        <h1 class="keuangan-judul">Kuitansi Pembayaran</h1>
                    </td>
                    <td class="keuangan-nomor">
                        <p class="label">Nomor Kuitansi</p>
                        <p class="nomor">{{ $kuitansi->nomor }}</p>
                        <p class="tanggal">{{ $kuitansi->tanggal?->locale('id')->translatedFormat('d F Y') }}</p>
                    </td>
                </tr>
            </table>

            @if ($tpl === 'modern_tabel')
                <table class="tabel-data" style="margin-top:4px">
                    <thead>
                        <tr>
                            <th style="width:34%">Keterangan</th>
                            <th>Rincian</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="teks-redup">Telah diterima dari</td>
                            <td class="tebal">{{ $mahasiswa?->nama ?? '-' }} ({{ $mahasiswa?->nim ?? '-' }})</td>
                        </tr>
                        <tr>
                            <td class="teks-redup">Program Studi</td>
                            <td>{{ $mahasiswa?->prodi?->nama ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td class="teks-redup">Untuk pembayaran</td>
                            <td>{{ $tagihan?->jenisTagihan?->nama ?? '-' }} &middot; {{ $tagihan?->tahunAkademik?->label ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td class="teks-redup">Nomor tagihan</td>
                            <td class="kode">{{ $tagihan?->nomor ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td class="teks-redup">Metode pembayaran</td>
                            <td>{{ $bayar?->label_metode ?? '-' }} &middot; Ref {{ $bayar?->nomor_referensi ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td class="teks-redup">Status</td>
                            <td class="tebal">{{ $bayar?->label_status ?? '-' }}</td>
                        </tr>
                    </tbody>
                </table>
            @else
                <table class="kwitansi-baris">
                    <tr>
                        <td class="label">Telah terima dari</td>
                        <td class="titik">:</td>
                        <td class="nilai">{{ $mahasiswa?->nama ?? '-' }} ({{ $mahasiswa?->nim ?? '-' }})</td>
                    </tr>
                    <tr>
                        <td class="label">Program Studi</td>
                        <td class="titik">:</td>
                        <td>{{ $mahasiswa?->prodi?->nama ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="label">Uang sejumlah</td>
                        <td class="titik">:</td>
                        <td class="nilai">Rp {{ number_format($nominal, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td class="label">Untuk pembayaran</td>
                        <td class="titik">:</td>
                        <td>{{ $tagihan?->jenisTagihan?->nama ?? '-' }} &middot; {{ $tagihan?->tahunAkademik?->label ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="label">Nomor tagihan</td>
                        <td class="titik">:</td>
                        <td class="kode">{{ $tagihan?->nomor ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="label">Metode</td>
                        <td class="titik">:</td>
                        <td>{{ $bayar?->label_metode ?? '-' }} &middot; Ref {{ $bayar?->nomor_referensi ?? '-' }}</td>
                    </tr>
                </table>
            @endif

            <div class="kwitansi-jumlah">
                <p class="label">Jumlah dibayar</p>
                <p class="angka">Rp {{ number_format($nominal, 0, ',', '.') }}</p>
            </div>

            <div class="terbilang">
                Terbilang: <strong>{{ \App\Support\Terbilang::rupiah($nominal) }}</strong>
            </div>

            <table class="kwitansi-kaki">
                <tr>
                    <td class="catatan">
                        Kuitansi ini sah tanpa tanda tangan basah. Pembayaran diverifikasi oleh
                        {{ $bayar?->verifikator?->name ?? 'admin keuangan' }}.
                        <br>Status pembayaran: {{ $bayar?->label_status ?? '-' }} &middot; Dicetak {{ now()->locale('id')->translatedFormat('d F Y H:i') }} WIB.
                    </td>
                    <td class="ttd">
                        <div>{{ $kuitansi->tanggal?->locale('id')->translatedFormat('d F Y') }}</div>
                        <div class="jabatan">Admin Keuangan</div>
                        <div class="ruang"></div>
                        <div class="nama">{{ $bayar?->verifikator?->name ?? '-' }}</div>
                        <div class="jabatan">Petugas Keuangan</div>
                    </td>
                </tr>
            </table>
        </div>
    </div>
@endsection
