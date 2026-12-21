@extends('layouts.cetak')

@section('judul', 'Surat Keterangan Lulus '.($mahasiswa?->nim ?? ''))

@section('konten')
    @php
        $sistem = \App\Models\PengaturanSistem::aktif();
        $dok = $sistem->dokumenConfig();
        $kota = $sistem->alamat ? trim(explode(',', $sistem->alamat)[count(explode(',', $sistem->alamat)) - 1]) : 'Bandung';
    @endphp

    @include('partials.kop', ['kopSistem' => $sistem, 'dok' => $dok])

    <div class="judul-blok">
        <h1>Surat Keterangan Lulus Yudisium</h1>
        <p class="judul-nomor">Nomor: {{ $yudisium->nomor_sk ?: 'SK/'.$yudisium->id.'/'.($yudisium->tahunAkademik?->tahun ?? now()->year) }}</p>
    </div>

    <div class="isi">
        <p>Yang bertanda tangan di bawah ini menerangkan bahwa:</p>
        <table class="tabel-identitas" style="margin-left:14px">
            <tr><td class="label">Nama</td><td class="titik">:</td><td><strong>{{ $mahasiswa?->nama ?? '-' }}</strong></td></tr>
            <tr><td class="label">NIM</td><td class="titik">:</td><td>{{ $mahasiswa?->nim ?? '-' }}</td></tr>
            <tr><td class="label">Program Studi</td><td class="titik">:</td><td>{{ $mahasiswa?->prodi?->nama ?? '-' }}</td></tr>
            @if ($mahasiswa?->prodi?->fakultas)
                <tr><td class="label">Fakultas</td><td class="titik">:</td><td>{{ $mahasiswa->prodi->fakultas->nama }}</td></tr>
            @endif
            <tr><td class="label">IPK</td><td class="titik">:</td><td><strong>{{ $ipk === null ? '-' : number_format($ipk, 2, ',', '.') }}</strong></td></tr>
            <tr><td class="label">Total SKS</td><td class="titik">:</td><td>{{ $sksLulus }}</td></tr>
            <tr><td class="label">Predikat</td><td class="titik">:</td><td>{{ $predikat ?? $yudisium->gelar ?? '-' }}</td></tr>
        </table>

        <p class="paragraf">Telah dinyatakan <strong>LULUS YUDISIUM</strong> pada periode {{ $yudisium->periode }} tanggal {{ $yudisium->tanggal_yudisium?->locale('id')->translatedFormat('d F Y') ?? '-' }}.</p>
        @if ($yudisium->nomor_ijazah)
            <div class="kotak kotak-tegas">Ijazah diterbitkan dengan nomor <strong>{{ $yudisium->nomor_ijazah }}</strong> tanggal {{ $yudisium->tanggal_ijazah?->locale('id')->translatedFormat('d F Y') ?? '-' }}.</div>
        @endif
        <p class="paragraf">Surat keterangan ini dibuat untuk dipergunakan sebagaimana mestinya.</p>
    </div>

    @php
        $penandatangan = [[
            'tempat_tanggal' => $kota.', '.($yudisium->tanggal_yudisium?->locale('id')->translatedFormat('d F Y') ?? now()->locale('id')->translatedFormat('d F Y')),
            'jabatan' => 'Pimpinan '.$sistem->nama_institusi,
            'nama' => 'Biro Akademik dan Kemahasiswaan',
            'keterangan' => $sistem->label_jenis,
        ]];
    @endphp
    @include('partials.ttd', ['qrDataUri' => $qrDataUri ?? null, 'verifikasiUrl' => $verifikasiUrl ?? null, 'penandatangan' => $penandatangan, 'labelQr' => 'Verifikasi keaslian dokumen'])
@endsection
