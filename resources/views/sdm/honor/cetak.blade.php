@extends('layouts.cetak')

@section('judul', 'Laporan Honor Mengajar')

@section('konten')
    @php
        $sistem = \App\Models\PengaturanSistem::aktif();
        $dok = $sistem->dokumenConfig();
    @endphp

    @include('partials.kop', ['kopSistem' => $sistem, 'dok' => $dok])

    <div class="judul-blok">
        <h1>Laporan Honor Mengajar</h1>
        <p class="judul-keterangan">
            {{ $tahunAkademik ? 'Tahun Akademik '.$tahunAkademik->label : 'Tahun akademik belum dipilih' }}
            @if ($prodiId)
                &middot; {{ $prodi->firstWhere('id', $prodiId)?->nama }}
            @endif
        </p>
    </div>

    <table class="ringkasan">
        <tr>
            <td><p class="label">Total SKS</p><p class="nilai">{{ $totalSks }}</p></td>
            <td><p class="label">Total Jam/Semester</p><p class="nilai">{{ number_format($totalJam, 2, ',', '.') }}</p></td>
            <td><p class="label">Total Honor/Semester</p><p class="nilai">Rp {{ number_format($totalHonor, 0, ',', '.') }}</p></td>
        </tr>
    </table>

    <table class="tabel-data" style="font-size:7.8pt;table-layout:fixed">
        <thead>
            <tr>
                <th class="tengah" style="width:4%">No</th>
                <th style="width:10%">NIDN</th>
                <th style="width:26%">Nama</th>
                <th style="width:13%">Prodi</th>
                <th class="kanan" style="width:6%">Kelas</th>
                <th class="kanan" style="width:5%">SKS</th>
                <th class="kanan" style="width:9%">Jam/Minggu</th>
                <th class="kanan" style="width:13%">Honor/Semester</th>
                <th class="kanan" style="width:12%">Honor/Bulan</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rekap as $i => $baris)
                <tr>
                    <td class="tengah">{{ $i + 1 }}</td>
                    <td class="kode">{{ $baris['dosen']->nidn }}</td>
                    <td>{{ $baris['dosen']->nama }}</td>
                    <td>{{ $baris['dosen']->prodi?->nama ?? '-' }}</td>
                    <td class="kanan">{{ $baris['jumlah_kelas'] }}</td>
                    <td class="kanan">{{ $baris['total_sks'] }}</td>
                    <td class="kanan">{{ number_format((float) $baris['jam_minggu'], 2, ',', '.') }}</td>
                    <td class="kanan">Rp {{ number_format((float) $baris['honor_semester'], 0, ',', '.') }}</td>
                    <td class="kanan">Rp {{ number_format((float) $baris['honor_bulanan'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="9" class="teks-redup">Belum ada data honor.</td></tr>
            @endforelse
        </tbody>
    </table>

    <p class="teks-kecil" style="margin-top:10px">Dicetak pada {{ now()->locale('id')->translatedFormat('d F Y H:i') }} WIB.</p>
@endsection
