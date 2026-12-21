@extends('layouts.cetak')

@section('judul', 'Berita Acara RPL '.($mahasiswa?->nim ?? ''))

@section('konten')
    @php
        $sistem = \App\Models\PengaturanSistem::aktif();
        $dok = $sistem->dokumenConfig();
        $kota = $sistem->alamat ? trim(explode(',', $sistem->alamat)[count(explode(',', $sistem->alamat)) - 1]) : 'Bandung';
    @endphp

    @include('partials.kop', ['kopSistem' => $sistem, 'dok' => $dok])

    <div class="judul-blok">
        <h1>Berita Acara Penilaian RPL</h1>
        <p class="judul-nomor">Nomor: BA-RPL/{{ str_pad((string) $pengajuan->id, 3, '0', STR_PAD_LEFT) }}/{{ $pengajuan->tanggal_pengajuan?->format('Y') ?? now()->year }}</p>
    </div>

    <div class="isi">
        <p>Pada hari ini, {{ now()->locale('id')->translatedFormat('l, d F Y') }}, telah dilakukan penilaian Rekognisi Pembelajaran Lampau (RPL) untuk:</p>
        <table class="tabel-identitas" style="margin-left:14px">
            <tr><td class="label">Nama Mahasiswa</td><td class="titik">:</td><td><strong>{{ $mahasiswa?->nama ?? '-' }}</strong></td></tr>
            <tr><td class="label">NIM</td><td class="titik">:</td><td>{{ $mahasiswa?->nim ?? '-' }}</td></tr>
            <tr><td class="label">Program Studi</td><td class="titik">:</td><td>{{ $mahasiswa?->prodi?->nama ?? '-' }}</td></tr>
            <tr><td class="label">Tanggal Pengajuan</td><td class="titik">:</td><td>{{ $pengajuan->tanggal_pengajuan?->format('d/m/Y') ?? '-' }}</td></tr>
            <tr><td class="label">Status</td><td class="titik">:</td><td>{{ $pengajuan->label_status }}</td></tr>
        </table>

        <h2 class="bagian-judul">Hasil Penilaian Mata Kuliah</h2>
        <table class="tabel-data">
            <thead>
                <tr>
                    <th class="tengah" style="width:5%">No</th>
                    <th>Mata Kuliah</th>
                    <th class="tengah" style="width:7%">SKS</th>
                    <th style="width:15%">Nilai</th>
                    <th style="width:15%">Rekomendasi</th>
                    <th style="width:18%">Asesor</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($pengajuan->mataKuliah as $indeks => $item)
                    <tr>
                        <td class="tengah">{{ $indeks + 1 }}</td>
                        <td><strong>{{ $item->mataKuliah?->kode }}</strong> - {{ $item->mataKuliah?->nama }}</td>
                        <td class="tengah">{{ $item->sks }}</td>
                        <td>{{ $item->nilai_angka !== null ? number_format($item->nilai_angka, 2, ',', '.') : '-' }} ({{ $item->nilai_huruf ?? '-' }})</td>
                        <td>{{ $item->label_rekomendasi }}</td>
                        <td>{{ $item->asesor?->nama ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        @if ($pengajuan->catatan)
            <div class="kotak kotak-tegas"><strong>Catatan:</strong> {{ $pengajuan->catatan }}</div>
        @endif
        <p class="paragraf">Demikian berita acara ini dibuat dengan sebenarnya untuk dipergunakan sebagaimana mestinya.</p>
    </div>

    <table class="ttd-ganda">
        <tr>
            <td>
                <p class="ttd-tempat">{{ $kota }}, {{ $pengajuan->tanggal_pengajuan?->locale('id')->translatedFormat('d F Y') ?? now()->locale('id')->translatedFormat('d F Y') }}</p>
                <p class="ttd-jabatan">Asesor RPL</p>
                <div class="ttd-ruang"></div>
                <p class="ttd-nama">{{ $pengajuan->mataKuliah->first()?->asesor?->nama ?? 'Asesor RPL' }}</p>
            </td>
            <td>
                <p class="ttd-tempat">{{ $kota }}, {{ now()->locale('id')->translatedFormat('d F Y') }}</p>
                <p class="ttd-jabatan">Admin Akademik</p>
                <div class="ttd-ruang"></div>
                <p class="ttd-nama">{{ $pengajuan->diprosesOleh?->name ?? 'Biro Akademik' }}</p>
            </td>
        </tr>
    </table>

    @if ($qrDataUri)
        <div style="margin-top:10px">
            <table class="ttd-baris" style="margin-top:4px">
                <tr>
                    <td class="ttd-kiri" style="width:42%">
                        <div class="ttd-kotak" style="width:190px">
                            <strong>Verifikasi keaslian berita acara</strong>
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
