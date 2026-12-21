@extends('layouts.cetak')

@section('judul', 'Surat '.($surat->nomor_surat ?? '-'))

@section('konten')
    @php
        $sistem = \App\Models\PengaturanSistem::aktif();
        $dok = $sistem->dokumenConfig();
        $tglSurat = ($surat->tanggal ?? now())->locale('id')->translatedFormat('d F Y');
        $kota = $sistem->alamat ? trim(explode(',', $sistem->alamat)[count(explode(',', $sistem->alamat)) - 1]) : 'Bandung';
        $judulSurat = $surat->label_jenis_surat !== '-' ? $surat->label_jenis_surat : 'Surat Keterangan';
    @endphp

    @include('partials.kop', ['kopSistem' => $sistem, 'dok' => $dok])

    <div class="judul-blok">
        <h1>{{ $judulSurat }}</h1>
        <p class="judul-nomor">Nomor: {{ $surat->nomor_surat ?? '-' }}</p>
        @if ($surat->tanggal)
            <p class="judul-keterangan">Ditetapkan {{ $tglSurat }}</p>
        @endif
    </div>

    <div class="isi">
        <table class="tabel-identitas" style="margin-bottom:6px">
            <tr>
                <td class="label" style="width:18%">Tanggal</td>
                <td class="titik">:</td>
                <td>{{ $tglSurat }}</td>
            </tr>
            <tr>
                <td class="label">Nomor Surat</td>
                <td class="titik">:</td>
                <td>{{ $surat->nomor_surat ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">Perihal</td>
                <td class="titik">:</td>
                <td><strong>{{ $surat->perihal }}</strong></td>
            </tr>
            <tr>
                <td class="label">Kepada</td>
                <td class="titik">:</td>
                <td>{{ $surat->tujuan ?: '-' }}</td>
            </tr>
            <tr>
                <td class="label">Sifat / Lampiran</td>
                <td class="titik">:</td>
                <td>{{ $surat->label_sifat }}{{ $surat->lampiran ? ' · '.$surat->lampiran : '' }}</td>
            </tr>
        </table>

        <p>Yang bertanda tangan di bawah ini menerangkan bahwa:</p>

        @if ($mahasiswa)
            <table class="tabel-identitas" style="margin-left:14px">
                <tr><td class="label">Nama</td><td class="titik">:</td><td><strong>{{ $mahasiswa->nama }}</strong></td></tr>
                <tr><td class="label">NIM</td><td class="titik">:</td><td>{{ $mahasiswa->nim }}</td></tr>
                <tr><td class="label">Program Studi</td><td class="titik">:</td><td>{{ $mahasiswa->prodi?->nama }}</td></tr>
                @if ($mahasiswa->prodi?->fakultas)
                    <tr><td class="label">Fakultas</td><td class="titik">:</td><td>{{ $mahasiswa->prodi->fakultas->nama }}</td></tr>
                @endif
                <tr><td class="label">Angkatan</td><td class="titik">:</td><td>{{ $mahasiswa->angkatan }}</td></tr>
            </table>

            @if ($surat->jenis_surat === 'aktif_kuliah')
                <p class="paragraf">Adalah benar mahasiswa aktif pada semester ini{{ $tahunAkademik ? ' tahun akademik '.$tahunAkademik->label : '' }} dan yang bersangkutan berstatus aktif sebagai mahasiswa di {{ $sistem->nama_institusi }}.</p>
            @elseif ($surat->jenis_surat === 'lulus')
                <p class="paragraf">Adalah benar mahasiswa yang telah menyelesaikan seluruh kewajiban akademik dan dinyatakan <strong>LULUS</strong>.</p>
                <table class="tabel-identitas" style="margin-left:14px">
                    <tr><td class="label">IPK</td><td class="titik">:</td><td><strong>{{ $ipk === null ? '-' : number_format($ipk, 2, ',', '.') }}</strong></td></tr>
                    <tr><td class="label">Total SKS Lulus</td><td class="titik">:</td><td><strong>{{ $sksLulus }}</strong></td></tr>
                </table>
            @else
                <p class="paragraf">{{ $surat->perihal }}.</p>
            @endif
        @else
            <table class="tabel-identitas" style="margin-left:14px">
                <tr><td class="label">Perihal</td><td class="titik">:</td><td>{{ $surat->perihal }}</td></tr>
                <tr><td class="label">Penerima</td><td class="titik">:</td><td>{{ $surat->tujuan ?? '-' }}</td></tr>
                <tr><td class="label">Tanggal Surat</td><td class="titik">:</td><td>{{ $tglSurat }}</td></tr>
            </table>
            <p class="paragraf">Sehubungan dengan perihal tersebut, bersama surat ini kami sampaikan informasi sebagai berikut: {{ $surat->perihal }}.</p>
        @endif

        <p class="paragraf">Demikian surat keterangan ini dibuat untuk dipergunakan sebagaimana mestinya.</p>
    </div>

    @php
        $penandatangan = [[
            'tempat_tanggal' => $kota.', '.$tglSurat,
            'jabatan' => 'Pimpinan '.$sistem->nama_institusi,
            'nama' => 'Biro Akademik dan Kemahasiswaan',
            'keterangan' => $sistem->label_jenis,
        ]];
    @endphp
    @include('partials.ttd', ['qrDataUri' => $qrDataUri ?? null, 'verifikasiUrl' => $verifikasiUrl ?? null, 'penandatangan' => $penandatangan, 'labelQr' => 'Verifikasi keaslian surat'])

    @if (! empty($surat->tujuan))
        <div class="tembusan">
            <p>Tembusan:</p>
            <ol>
                <li>{{ $surat->tujuan }}</li>
                <li>Arsip</li>
            </ol>
        </div>
    @endif
@endsection
