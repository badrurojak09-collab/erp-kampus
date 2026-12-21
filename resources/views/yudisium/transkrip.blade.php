@extends('layouts.cetak')

@section('judul', 'Transkrip Final '.($mahasiswa?->nim ?? ''))

@section('konten')
    @php
        $sistem = \App\Models\PengaturanSistem::aktif();
        $dok = $sistem->dokumenConfig();
    @endphp

    @include('partials.kop', ['kopSistem' => $sistem, 'dok' => $dok])

    <div class="judul-blok">
        <h1>Transkrip Nilai Akademik Final</h1>
        <p class="judul-keterangan">Dicetak pada {{ now()->locale('id')->translatedFormat('d F Y H:i') }} WIB</p>
    </div>

    @include('siakad.khs._identitas-cetak')

    @include('siakad.khs._tabel-cetak', ['tampilkanIps' => true])

    <div class="kotak kotak-tegas" style="margin-top:10px">
        <table class="tabel-identitas" style="margin:0">
            <tr><td class="label" style="width:30%">IPK Akhir</td><td class="titik">:</td><td><strong>{{ $ipk === null ? '-' : number_format($ipk, 2, ',', '.') }}</strong></td></tr>
            <tr><td class="label">Total SKS Lulus</td><td class="titik">:</td><td><strong>{{ $sksLulus }}</strong></td></tr>
            <tr><td class="label">Predikat Kelulusan</td><td class="titik">:</td><td><strong>{{ $predikat ?? $yudisium->gelar ?? 'Belum ditentukan' }}</strong></td></tr>
            <tr><td class="label">Nomor Ijazah</td><td class="titik">:</td><td><strong>{{ $yudisium->nomor_ijazah ?? '-' }}</strong></td></tr>
        </table>
    </div>

    @if ($qrDataUri)
        <div style="margin-top:12px">
            <table class="ttd-baris" style="margin-top:4px">
                <tr>
                    <td class="ttd-kiri" style="width:46%">
                        <div class="ttd-kotak" style="width:190px">
                            <strong>Verifikasi keaslian transkrip</strong>
                            <img src="{{ $qrDataUri }}" alt="QR verifikasi">
                            @if ($verifikasiUrl)
                                <div class="ttd-url">{{ $verifikasiUrl }}</div>
                            @endif
                        </div>
                    </td>
                    <td></td>
                </tr>
            </table>
        </div>
    @endif
@endsection
