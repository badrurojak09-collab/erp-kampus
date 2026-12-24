@extends('layouts.cetak')

@section('judul', 'Lampiran Konversi '.$pindahan->nama)

@section('konten')
    @php
        $sistem = \App\Models\PengaturanSistem::aktif();
        $dok = $dokumen ?? $sistem->dokumenConfig();
        $kota = $sistem->alamat ? trim(explode(',', $sistem->alamat)[count(explode(',', $sistem->alamat)) - 1]) : 'Bandung';
        $tanggalSk = ($pindahan->tanggal_sk ?? now())->locale('id')->translatedFormat('d F Y');
        $prodiTujuan = $pindahan->prodi;
        $ketuaNama = trim((string) ($prodiTujuan?->ketua_prodi_nama ?? ''));
        $ketuaGelar = trim(ltrim((string) ($prodiTujuan?->ketua_prodi_gelar ?? ''), ', '));
        if ($ketuaNama !== '' && $ketuaGelar !== '' && ! str_ends_with(mb_strtolower($ketuaNama), mb_strtolower($ketuaGelar))) {
            $ketuaNama .= ', '.$ketuaGelar;
        }
        $ketuaNidn = trim((string) ($prodiTujuan?->ketua_prodi_nidn ?? ''));
    @endphp

    @include('partials.kop', ['kopSistem' => $sistem, 'dok' => $dok])

    <div class="judul-blok">
        <h1>Lampiran Konversi dan Rekognisi Mata Kuliah</h1>
        <p class="judul-nomor">Nomor SK: {{ $pindahan->nomor_sk ?? '-' }}</p>
        <p class="judul-keterangan">Tanggal SK: {{ $tanggalSk }}</p>
    </div>

    <table class="tabel-identitas">
        <tr><td class="label">Nama Mahasiswa</td><td class="titik">:</td><td><strong>{{ $pindahan->nama }}</strong></td></tr>
        <tr><td class="label">NIM Baru</td><td class="titik">:</td><td><strong>{{ $pindahan->mahasiswa?->nim ?? '-' }}</strong></td></tr>
        <tr><td class="label">NIM Asal</td><td class="titik">:</td><td>{{ $pindahan->nim_asal }}</td></tr>
        <tr><td class="label">Perguruan Tinggi Asal</td><td class="titik">:</td><td>{{ $pindahan->perguruan_tinggi_asal }}</td></tr>
        <tr><td class="label">Program Studi Asal</td><td class="titik">:</td><td>{{ $pindahan->prodi_asal }} ({{ $pindahan->jenjang_asal }})</td></tr>
        <tr><td class="label">Program Studi Tujuan</td><td class="titik">:</td><td><strong>{{ $prodiTujuan?->nama ?? '-' }}</strong> ({{ $prodiTujuan?->jenjang ?? '-' }})</td></tr>
        <tr><td class="label">Tahun Akademik Masuk</td><td class="titik">:</td><td>{{ $pindahan->tahunAkademik?->label ?? '-' }}</td></tr>
    </table>

    <h2 class="bagian-judul">Daftar Konversi Mata Kuliah</h2>
    <table class="tabel-data" style="font-size:8pt">
        <thead>
            <tr>
                <th>No</th>
                <th>MK Asal</th>
                <th class="tengah">SKS Asal</th>
                <th class="tengah">Nilai Asal</th>
                <th>MK Tujuan</th>
                <th class="tengah">SKS Diakui</th>
                <th class="tengah">Nilai Pengakuan</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($daftarKonversi as $indeks => $baris)
                <tr>
                    <td class="tengah">{{ $indeks + 1 }}</td>
                    <td>
                        {{ $baris->mata_kuliah_asal }}
                        @if ($baris->kode_mk_asal)
                            <span style="color:#6b6559">({{ $baris->kode_mk_asal }})</span>
                        @endif
                    </td>
                    <td class="tengah">{{ $baris->sks_asal }}</td>
                    <td class="tengah">
                        {{ $baris->nilai_asal ?: '-' }}
                        @if ($baris->nilai_angka_asal !== null)
                            / {{ number_format((float) $baris->nilai_angka_asal, 2, ',', '.') }}
                        @endif
                    </td>
                    <td>{{ $baris->mataKuliah ? $baris->mataKuliah->kode.' - '.$baris->mataKuliah->nama : 'Belum dipetakan / tidak diakui' }}</td>
                    <td class="tengah">{{ $baris->sks_diakui }}</td>
                    <td class="tengah">
                        {{ $baris->nilai_huruf ?: '-' }}
                        @if ($baris->nilai_angka !== null)
                            / {{ number_format((float) $baris->nilai_angka, 2, ',', '.') }}
                        @endif
                    </td>
                    <td>{{ $baris->label_status }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="tengah">Belum ada baris konversi mata kuliah.</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <td colspan="5" class="kanan"><strong>Total SKS Diakui</strong></td>
                <td class="tengah"><strong>{{ $totalSksDiakui }}</strong></td>
                <td colspan="2"></td>
            </tr>
        </tfoot>
    </table>

    <div class="kotak kotak-tegas">
        Total SKS diakui dari {{ $daftarKonversi->where('status', 'disetujui')->count() }} baris konversi yang disetujui:
        <strong>{{ $totalSksDiakui }} SKS</strong>. Nilai pengakuan mengikuti ketentuan program studi tujuan.
    </div>

    @php
        $penandatangan = [[
            'tempat_tanggal' => $kota.', '.$tanggalSk,
            'jabatan' => $ketuaNama !== ''
                ? 'Ketua Program Studi '.($prodiTujuan?->nama ?? '')
                : 'Pimpinan '.$sistem->nama_institusi,
            'nama' => $ketuaNama !== '' ? $ketuaNama : 'Biro Akademik dan Kemahasiswaan',
            'keterangan' => $ketuaNama !== ''
                ? ($ketuaNidn !== '' ? 'NIDN '.$ketuaNidn : $sistem->nama_institusi)
                : $sistem->label_jenis,
        ]];
    @endphp
    @include('partials.ttd', ['penandatangan' => $penandatangan])
@endsection
