@extends('layouts.cetak')

@section('judul', 'Laporan Mahasiswa Pindahan')

@section('konten')
    @php
        $sistem = \App\Models\PengaturanSistem::aktif();
        $dok = $dokumen ?? $sistem->dokumenConfig();
        $kota = $sistem->alamat ? trim(explode(',', $sistem->alamat)[count(explode(',', $sistem->alamat)) - 1]) : 'Bandung';
    @endphp

    @include('partials.kop', ['kopSistem' => $sistem, 'dok' => $dok])

    <div class="judul-blok">
        <h1>Laporan Mahasiswa Pindahan</h1>
        <p class="judul-keterangan">{{ $keteranganFilter }}</p>
        <p class="judul-keterangan">Dicetak {{ now()->locale('id')->translatedFormat('d F Y') }}</p>
    </div>

    <table class="ringkasan" style="margin-bottom:8px">
        <tr>
            <td>
                <p class="label">Total Pengajuan</p>
                <p class="nilai">{{ $ringkasan['total_pengajuan'] }}</p>
            </td>
            <td>
                <p class="label">Mahasiswa Disetujui</p>
                <p class="nilai">{{ $ringkasan['jumlah_mahasiswa_disetujui'] }}</p>
            </td>
            <td>
                <p class="label">Total SKS Diakui</p>
                <p class="nilai">{{ $ringkasan['total_sks_diakui'] }}</p>
            </td>
        </tr>
    </table>

    <p class="teks-kecil" style="margin:0 0 8px">
        Rincian per status:
        @foreach (\App\Models\MahasiswaPindahan::STATUS as $nilai => $label)
            {{ $label }}: <strong>{{ $ringkasan['per_status'][$nilai] ?? 0 }}</strong>@if (! $loop->last) &middot; @endif
        @endforeach
    </p>

    <table class="tabel-data" style="font-size:8pt">
        <thead>
            <tr>
                <th>No</th>
                <th>Nama</th>
                <th>NIM Baru</th>
                <th>Prodi</th>
                <th>Kampus Asal</th>
                <th>Status</th>
                <th>Tanggal SK</th>
                <th class="tengah">Baris Konversi</th>
                <th class="tengah">Total SKS</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($pengajuan as $indeks => $baris)
                <tr>
                    <td class="tengah">{{ $indeks + 1 }}</td>
                    <td>
                        {{ $baris->nama }}
                        <span style="color:#6b6559">({{ $baris->nim_asal }})</span>
                    </td>
                    <td>{{ $baris->mahasiswa?->nim ?? '-' }}</td>
                    <td>{{ $baris->prodi?->nama ?? '-' }}</td>
                    <td>{{ $baris->perguruan_tinggi_asal }}</td>
                    <td>{{ $baris->label_status }}</td>
                    <td>{{ $baris->tanggal_sk?->format('d/m/Y') ?? '-' }}</td>
                    <td class="tengah">{{ $baris->konversi_count ?? 0 }}</td>
                    <td class="tengah">{{ $baris->total_sks_diakui }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="tengah">Tidak ada pengajuan mahasiswa pindahan sesuai filter.</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <td colspan="7" class="kanan"><strong>Total</strong></td>
                <td class="tengah"><strong>{{ $pengajuan->sum('konversi_count') }}</strong></td>
                <td class="tengah"><strong>{{ $ringkasan['total_sks_diakui'] }}</strong></td>
            </tr>
        </tfoot>
    </table>

    @php
        $penandatangan = [[
            'tempat_tanggal' => $kota.', '.now()->locale('id')->translatedFormat('d F Y'),
            'jabatan' => 'Pimpinan '.$sistem->nama_institusi,
            'nama' => 'Biro Akademik dan Kemahasiswaan',
            'keterangan' => $sistem->label_jenis,
        ]];
    @endphp
    @include('partials.ttd', ['penandatangan' => $penandatangan])
@endsection
