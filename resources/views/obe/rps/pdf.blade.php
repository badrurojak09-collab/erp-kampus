@extends('layouts.cetak')

@section('judul', 'RPS '.$rps->judul)

@section('konten')
    @php
        $sistem = \App\Models\PengaturanSistem::aktif();
        $dok = $sistem->dokumenConfig();
        $kota = $sistem->alamat ? trim(explode(',', $sistem->alamat)[count(explode(',', $sistem->alamat)) - 1]) : 'Bandung';
    @endphp

    @include('partials.kop', ['kopSistem' => $sistem, 'dok' => $dok])

    <div class="judul-blok">
        <h1>Rencana Pembelajaran Semester</h1>
        <p class="judul-keterangan">{{ $rps->judul }} &middot; Dicetak {{ now()->locale('id')->translatedFormat('d F Y') }}</p>
    </div>

    <div class="isi">
        <table class="tabel-identitas">
            <tr><td class="label">Mata Kuliah</td><td class="titik">:</td><td>{{ $rps->mataKuliah?->nama ?? $rps->kelas?->mataKuliah?->nama ?? '-' }}</td></tr>
            <tr><td class="label">Kode</td><td class="titik">:</td><td>{{ $rps->mataKuliah?->kode ?? $rps->kelas?->mataKuliah?->kode ?? '-' }}</td></tr>
            <tr><td class="label">Kelas</td><td class="titik">:</td><td>{{ $rps->kelas?->kode_kelas ?? '-' }}</td></tr>
            <tr><td class="label">Dosen</td><td class="titik">:</td><td>{{ $rps->dosen?->nama ?? '-' }}</td></tr>
            <tr><td class="label">Tahun Akademik</td><td class="titik">:</td><td>{{ $rps->tahunAkademik?->label ?? '-' }}</td></tr>
        </table>

        @if ($rps->deskripsi)
            <h2 class="bagian-judul">Deskripsi</h2>
            <p style="white-space: pre-line;">{{ $rps->deskripsi }}</p>
        @endif

        <h2 class="bagian-judul">Daftar Pertemuan</h2>
        <table class="tabel-data" style="font-size:8.4pt;">
            <thead>
                <tr>
                    <th class="tengah" style="width:6%">Minggu</th>
                    <th style="width:14%">Sub-CPMK</th>
                    <th style="width:34%">Materi</th>
                    <th style="width:16%">Metode</th>
                    <th style="width:18%">Penilaian</th>
                    <th class="tengah" style="width:8%">Bobot</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rps->pertemuan as $p)
                    <tr>
                        <td class="tengah">{{ $p->minggu }}</td>
                        <td>{{ $p->subCpmk?->kode ?? '-' }}</td>
                        <td>{{ $p->materi ?? '-' }}</td>
                        <td>{{ $p->metode ?? '-' }}</td>
                        <td>{{ $p->bentuk_penilaian ?? '-' }}</td>
                        <td class="tengah">{{ $p->bobot ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="teks-redup" style="text-align:center">Belum ada pertemuan.</td></tr>
                @endforelse
            </tbody>
        </table>

        @if ($rps->referensi)
            <h2 class="bagian-judul">Referensi</h2>
            <p style="white-space: pre-line;">{{ $rps->referensi }}</p>
        @endif
    </div>
@endsection
