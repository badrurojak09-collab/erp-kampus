@extends('layouts.cetak')

@section('judul', 'Surat Keterangan MBKM '.($mahasiswa?->nim ?? ''))

@section('konten')
    @php
        $sistem = \App\Models\PengaturanSistem::aktif();
        $dok = $sistem->dokumenConfig();
        $kota = $sistem->alamat ? trim(explode(',', $sistem->alamat)[count(explode(',', $sistem->alamat)) - 1]) : 'Bandung';
    @endphp

    @include('partials.kop', ['kopSistem' => $sistem, 'dok' => $dok])

    <div class="judul-blok">
        <h1>Surat Keterangan Mengikuti Program MBKM</h1>
        <p class="judul-nomor">Nomor: SK-MBKM/{{ str_pad((string) $pendaftar->id, 3, '0', STR_PAD_LEFT) }}/{{ $pendaftar->program?->tahunAkademik?->tahun ?? now()->year }}</p>
    </div>

    <div class="isi">
        <p>Yang bertanda tangan di bawah ini menerangkan bahwa:</p>
        <table class="tabel-identitas" style="margin-left:14px">
            <tr><td class="label">Nama Mahasiswa</td><td class="titik">:</td><td><strong>{{ $mahasiswa?->nama ?? '-' }}</strong></td></tr>
            <tr><td class="label">NIM</td><td class="titik">:</td><td>{{ $mahasiswa?->nim ?? '-' }}</td></tr>
            <tr><td class="label">Program Studi</td><td class="titik">:</td><td>{{ $mahasiswa?->prodi?->nama ?? '-' }}</td></tr>
            <tr><td class="label">Fakultas</td><td class="titik">:</td><td>{{ $mahasiswa?->prodi?->fakultas?->nama ?? '-' }}</td></tr>
        </table>

        <p>Adalah benar peserta Program Merdeka Belajar Kampus Merdeka (MBKM) berikut:</p>
        <table class="tabel-identitas" style="margin-left:14px">
            <tr><td class="label">Program</td><td class="titik">:</td><td><strong>{{ $pendaftar->program?->nama ?? '-' }}</strong></td></tr>
            <tr><td class="label">Jenis</td><td class="titik">:</td><td>{{ $pendaftar->program?->label_jenis ?? '-' }}</td></tr>
            <tr><td class="label">Mitra</td><td class="titik">:</td><td>{{ $pendaftar->program?->mitra ?? '-' }}</td></tr>
            <tr><td class="label">Periode</td><td class="titik">:</td><td>{{ $pendaftar->program?->tanggal_mulai?->format('d/m/Y') ?? '-' }} s.d. {{ $pendaftar->program?->tanggal_selesai?->format('d/m/Y') ?? '-' }}</td></tr>
            <tr><td class="label">Dosen Pembimbing</td><td class="titik">:</td><td>{{ $pendaftar->dosenPembimbing?->nama ?? '-' }}</td></tr>
            <tr><td class="label">Status</td><td class="titik">:</td><td>{{ $pendaftar->label_status }}</td></tr>
        </table>

        @if ($pendaftar->konversi->where('status', 'disetujui')->isNotEmpty())
            <h2 class="bagian-judul">Mata Kuliah yang Diakui melalui Konversi MBKM</h2>
            <table class="tabel-data">
                <thead>
                    <tr>
                        <th style="width:16%">Kode</th>
                        <th>Mata Kuliah</th>
                        <th class="tengah" style="width:9%">SKS</th>
                        <th class="kanan" style="width:14%">Nilai</th>
                        <th class="tengah" style="width:10%">Huruf</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($pendaftar->konversi->where('status', 'disetujui') as $item)
                        <tr>
                            <td class="kode">{{ $item->mataKuliah?->kode ?? '-' }}</td>
                            <td>{{ $item->mataKuliah?->nama ?? '-' }}</td>
                            <td class="tengah">{{ $item->sks }}</td>
                            <td class="kanan">{{ $item->nilai_angka !== null ? number_format($item->nilai_angka, 2, ',', '.') : '-' }}</td>
                            <td class="tengah tebal">{{ $item->nilai_huruf ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <p class="paragraf">Surat keterangan ini dibuat untuk dipergunakan sebagaimana mestinya.</p>
    </div>

    @php
        $penandatangan = [[
            'tempat_tanggal' => $kota.', '.now()->locale('id')->translatedFormat('d F Y'),
            'jabatan' => 'Biro Akademik',
            'nama' => 'Admin Akademik',
            'keterangan' => $sistem->nama_institusi,
        ]];
    @endphp
    @include('partials.ttd', ['qrDataUri' => $qrDataUri ?? null, 'verifikasiUrl' => $verifikasiUrl ?? null, 'penandatangan' => $penandatangan, 'labelQr' => 'Verifikasi keaslian surat'])
@endsection
