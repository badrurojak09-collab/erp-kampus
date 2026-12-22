@extends('layouts.cetak')

@php
    $sistem = $sistem ?? \App\Models\PengaturanSistem::aktif();
    $dok = $dokumen ?? $sistem->dokumenConfig();
    $perpus = $perpustakaan ?? $sistem->perpustakaanConfig();
    $tpl = $dok['templat_keuangan'];
@endphp

@section('judul', 'Kartu Anggota '.$anggota->nomor_anggota)

@section('jenis', 'keuangan')

@section('konten')
    @include('partials.kop', ['kopSistem' => $sistem, 'dok' => $dok])

    <div class="{{ $tpl === 'klasik_kotak' || $tpl === 'elegan_bingkai' ? 'kwitansi-kotak' : '' }}">
        <div class="{{ $tpl === 'klasik_kotak' ? 'kwitansi-kotak-dalam' : '' }}">
            <table class="keuangan-kepala">
                <tr>
                    <td>
                        <p class="keuangan-subjudul">{{ $perpus['nama_perpustakaan'] }}</p>
                        <h1 class="keuangan-judul">Kartu Anggota Perpustakaan</h1>
                    </td>
                    <td class="keuangan-nomor">
                        <p class="label">Nomor Anggota</p>
                        <p class="nomor">{{ $anggota->nomor_anggota }}</p>
                        <p class="tanggal">Status: {{ $anggota->label_status }}</p>
                    </td>
                </tr>
            </table>

            <table style="width:100%; border-collapse:collapse; margin-top:8px;">
                <tr>
                    <td style="vertical-align:top; border:0; padding:0; padding-right:16px;">
                        @if ($tpl === 'modern_tabel')
                            <table class="tabel-data" style="margin-top:0">
                                <thead>
                                    <tr>
                                        <th style="width:36%">Keterangan</th>
                                        <th>Data Anggota</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td class="teks-redup">Nama Lengkap</td>
                                        <td class="tebal">{{ $anggota->nama }}</td>
                                    </tr>
                                    <tr>
                                        <td class="teks-redup">Jenis Anggota</td>
                                        <td>{{ $anggota->label_tipe }}</td>
                                    </tr>
                                    <tr>
                                        <td class="teks-redup">NIM / NIDN / NIP</td>
                                        <td class="kode">{{ $anggota->identitas }}</td>
                                    </tr>
                                    <tr>
                                        <td class="teks-redup">Program Studi / Unit</td>
                                        <td>{{ $anggota->unit }}</td>
                                    </tr>
                                    <tr>
                                        <td class="teks-redup">Tanggal Daftar</td>
                                        <td>{{ $anggota->tanggal_daftar?->locale('id')->translatedFormat('d F Y') ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <td class="teks-redup">Masa Berlaku</td>
                                        <td class="tebal">{{ $anggota->masa_berlaku?->locale('id')->translatedFormat('d F Y') ?? 'Selama Aktif' }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        @else
                            <table class="kwitansi-baris" style="margin-top:0">
                                <tr>
                                    <td class="label">Nama Lengkap</td>
                                    <td class="titik">:</td>
                                    <td class="nilai">{{ $anggota->nama }}</td>
                                </tr>
                                <tr>
                                    <td class="label">Jenis Anggota</td>
                                    <td class="titik">:</td>
                                    <td>{{ $anggota->label_tipe }}</td>
                                </tr>
                                <tr>
                                    <td class="label">NIM / NIDN / NIP</td>
                                    <td class="titik">:</td>
                                    <td class="kode">{{ $anggota->identitas }}</td>
                                </tr>
                                <tr>
                                    <td class="label">Prodi / Unit</td>
                                    <td class="titik">:</td>
                                    <td>{{ $anggota->unit }}</td>
                                </tr>
                                <tr>
                                    <td class="label">Tanggal Daftar</td>
                                    <td class="titik">:</td>
                                    <td>{{ $anggota->tanggal_daftar?->locale('id')->translatedFormat('d F Y') ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <td class="label">Masa Berlaku</td>
                                    <td class="titik">:</td>
                                    <td class="nilai">{{ $anggota->masa_berlaku?->locale('id')->translatedFormat('d F Y') ?? 'Selama Aktif' }}</td>
                                </tr>
                            </table>
                        @endif
                    </td>
                    <td style="width:142px; vertical-align:top; text-align:center; border:0; padding:0;">
                        <div style="border:0.9px solid var(--aksen-garis); background:var(--krem); padding:8px; text-align:center;">
                            @if (! empty($qrDataUri))
                                <img src="{{ $qrDataUri }}" alt="QR {{ $anggota->nomor_anggota }}" style="width:116px; height:116px; display:block; margin:0 auto;">
                            @else
                                <div style="width:116px; height:116px; line-height:116px; font-size:8pt; color:var(--redup); border:0.6px dashed var(--aksen-garis); margin:0 auto;">QR</div>
                            @endif
                            <p class="kode" style="margin:5px 0 0; font-size:8pt; font-weight:bold; color:var(--aksen-gelap);">{{ $anggota->nomor_anggota }}</p>
                        </div>
                    </td>
                </tr>
            </table>

            <div class="kotak kotak-tegas" style="margin-top:12px; font-size:8.4pt;">
                <strong>Ketentuan Penggunaan:</strong> Kartu ini wajib dibawa saat melakukan peminjaman di {{ $perpus['nama_perpustakaan'] }} dan tidak dapat dipindahtangankan.
            </div>

            <table class="kwitansi-kaki">
                <tr>
                    <td class="catatan">
                        Kartu ini dicetak resmi oleh sistem {{ $perpus['nama_perpustakaan'] }} pada
                        {{ now()->locale('id')->translatedFormat('d F Y H:i') }} WIB.
                        Pindai kode QR untuk membaca nomor anggota.
                    </td>
                    <td class="ttd">
                        <div>{{ now()->locale('id')->translatedFormat('d F Y') }}</div>
                        <div class="jabatan">Kepala Perpustakaan</div>
                        <div class="ruang"></div>
                        <div class="nama">{{ $perpus['nama_kepala_pustakawan'] }}</div>
                        <div class="jabatan">{{ $perpus['nama_perpustakaan'] }}</div>
                    </td>
                </tr>
            </table>
        </div>
    </div>
@endsection
