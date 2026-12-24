@extends('layouts.cetak')

@section('judul', 'Rekap BKD')

@section('konten')
    @php
        $sistem = \App\Models\PengaturanSistem::aktif();
        $dok = $sistem->dokumenConfig();
        $kota = $sistem->alamat ? trim(explode(',', $sistem->alamat)[count(explode(',', $sistem->alamat)) - 1]) : 'Bandung';
    @endphp

    @include('partials.kop', ['kopSistem' => $sistem, 'dok' => $dok])

    <div class="judul-blok">
        <h1>Rekap Beban Kerja Dosen (BKD)</h1>
        <p class="judul-keterangan">{{ $keterangan ?? '' }}</p>
    </div>

    <table class="ringkasan" style="margin-bottom:10px">
        <tr>
            <td style="width:20%"><p class="label">Total Dosen</p><p class="nilai">{{ number_format($hasil['ringkasan']['total_dosen'], 0, ',', '.') }}</p></td>
            <td style="width:20%"><p class="label">SKS Pengajaran</p><p class="nilai">{{ number_format($hasil['ringkasan']['sks_pengajaran'], 2, ',', '.') }}</p></td>
            <td style="width:20%"><p class="label">SKS Bimbingan</p><p class="nilai">{{ number_format($hasil['ringkasan']['sks_bimbingan'], 2, ',', '.') }}</p></td>
            <td style="width:20%"><p class="label">SKS Penguji</p><p class="nilai">{{ number_format($hasil['ringkasan']['sks_penguji'], 2, ',', '.') }}</p></td>
            <td style="width:20%"><p class="label">SKS Tugas Tambahan</p><p class="nilai">{{ number_format($hasil['ringkasan']['sks_tugas'], 2, ',', '.') }}</p></td>
        </tr>
        <tr>
            <td><p class="label">SKS Penelitian</p><p class="nilai">{{ number_format($hasil['ringkasan']['sks_penelitian'], 2, ',', '.') }}</p></td>
            <td><p class="label">SKS Pengabdian</p><p class="nilai">{{ number_format($hasil['ringkasan']['sks_pengabdian'], 2, ',', '.') }}</p></td>
            <td><p class="label">SKS Penunjang</p><p class="nilai">{{ number_format($hasil['ringkasan']['sks_penunjang'], 2, ',', '.') }}</p></td>
            <td><p class="label">Total SKS</p><p class="nilai">{{ number_format($hasil['ringkasan']['total_sks'], 2, ',', '.') }}</p></td>
            <td><p class="label">Batas Semester</p><p class="nilai">12–16 SKS</p></td>
        </tr>
        <tr>
            <td><p class="label">LKD SKS Memenuhi</p><p class="nilai">{{ number_format($hasil['ringkasan']['lkd_sks_memenuhi'], 2, ',', '.') }}</p></td>
            <td><p class="label">LKD SKS Terpenuhi (maks 16)</p><p class="nilai">{{ number_format($hasil['ringkasan']['lkd_sks_terpenuhi'], 2, ',', '.') }}</p></td>
            <td><p class="label">LKD Kinerja Lebih</p><p class="nilai">{{ number_format($hasil['ringkasan']['lkd_sks_kinerja_lebih'], 2, ',', '.') }}</p></td>
            <td><p class="label">LKD Belum Diverifikasi</p><p class="nilai">{{ number_format($hasil['ringkasan']['lkd_jumlah_belum'], 0, ',', '.') }} kegiatan</p></td>
            <td></td>
        </tr>
    </table>

    <p class="teks-kecil" style="margin:0 0 6px">
        Status beban per dosen: Kurang (&lt; 12 SKS), Memenuhi (12–16 SKS), Lebih (&gt; 16 SKS). Status hanya informasi dan tidak memblokir data.
        Kolom LKD: SKS memenuhi, SKS terpenuhi (dibatasi maksimal 16 SKS), kinerja lebih (selisih di atas 16 SKS), dan jumlah kegiatan LKD yang belum diverifikasi asesor.
    </p>

    <table class="tabel-data" style="font-size:6.6pt">
        <thead>
            <tr>
                <th>NIDN</th>
                <th>Nama Dosen</th>
                <th>Prodi</th>
                <th>Jabatan</th>
                <th class="kanan">Pengajaran</th>
                <th class="kanan">Bimbingan</th>
                <th class="kanan">Penguji</th>
                <th class="kanan">Tugas</th>
                <th class="kanan">Penelitian</th>
                <th class="kanan">Pengabdian</th>
                <th class="kanan">Penunjang</th>
                <th class="kanan">Total SKS</th>
                <th>Status</th>
                <th class="kanan">LKD Memenuhi</th>
                <th class="kanan">LKD Terpenuhi</th>
                <th class="kanan">LKD Kinerja Lebih</th>
                <th class="kanan">LKD Belum</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($hasil['baris'] as $item)
                <tr>
                    <td class="kode">{{ $item['nidn'] }}</td>
                    <td>{{ $item['nama'] }}</td>
                    <td>{{ $item['prodi'] }}</td>
                    <td>{{ $item['jabatan_akademik'] }}</td>
                    <td class="kanan">{{ number_format($item['sks_pengajaran'], 2, ',', '.') }}</td>
                    <td class="kanan">{{ number_format($item['sks_bimbingan'], 2, ',', '.') }}</td>
                    <td class="kanan">{{ number_format($item['sks_penguji'], 2, ',', '.') }}</td>
                    <td class="kanan">{{ number_format($item['sks_tugas'], 2, ',', '.') }}</td>
                    <td class="kanan">{{ number_format($item['sks_penelitian'], 2, ',', '.') }}</td>
                    <td class="kanan">{{ number_format($item['sks_pengabdian'], 2, ',', '.') }}</td>
                    <td class="kanan">{{ number_format($item['sks_penunjang'], 2, ',', '.') }}</td>
                    <td class="kanan">{{ number_format($item['total_sks'], 2, ',', '.') }}</td>
                    <td>{{ $item['status_beban_label'] }}</td>
                    <td class="kanan">{{ number_format($item['lkd_sks_memenuhi'], 2, ',', '.') }}</td>
                    <td class="kanan">{{ number_format($item['lkd_sks_terpenuhi'], 2, ',', '.') }}</td>
                    <td class="kanan">{{ number_format($item['lkd_sks_kinerja_lebih'], 2, ',', '.') }}</td>
                    <td class="kanan">{{ $item['lkd_jumlah_belum'] }}</td>
                </tr>
            @empty
                <tr><td colspan="17" class="tengah">Belum ada data dosen atau kegiatan BKD sesuai filter.</td></tr>
            @endforelse
        </tbody>
        @if ($hasil['baris']->isNotEmpty())
            <tfoot>
                <tr>
                    <td colspan="4">TOTAL ({{ number_format($hasil['ringkasan']['total_dosen'], 0, ',', '.') }} dosen)</td>
                    <td class="kanan">{{ number_format($hasil['ringkasan']['sks_pengajaran'], 2, ',', '.') }}</td>
                    <td class="kanan">{{ number_format($hasil['ringkasan']['sks_bimbingan'], 2, ',', '.') }}</td>
                    <td class="kanan">{{ number_format($hasil['ringkasan']['sks_penguji'], 2, ',', '.') }}</td>
                    <td class="kanan">{{ number_format($hasil['ringkasan']['sks_tugas'], 2, ',', '.') }}</td>
                    <td class="kanan">{{ number_format($hasil['ringkasan']['sks_penelitian'], 2, ',', '.') }}</td>
                    <td class="kanan">{{ number_format($hasil['ringkasan']['sks_pengabdian'], 2, ',', '.') }}</td>
                    <td class="kanan">{{ number_format($hasil['ringkasan']['sks_penunjang'], 2, ',', '.') }}</td>
                    <td class="kanan">{{ number_format($hasil['ringkasan']['total_sks'], 2, ',', '.') }}</td>
                    <td></td>
                    <td class="kanan">{{ number_format($hasil['ringkasan']['lkd_sks_memenuhi'], 2, ',', '.') }}</td>
                    <td class="kanan">{{ number_format($hasil['ringkasan']['lkd_sks_terpenuhi'], 2, ',', '.') }}</td>
                    <td class="kanan">{{ number_format($hasil['ringkasan']['lkd_sks_kinerja_lebih'], 2, ',', '.') }}</td>
                    <td class="kanan">{{ $hasil['ringkasan']['lkd_jumlah_belum'] }}</td>
                </tr>
            </tfoot>
        @endif
    </table>

    <div class="kotak kotak-tegas" style="margin-top:10px">
        <strong>Catatan Verifikasi:</strong>
        Rekap BKD ini disusun dari data pengajaran, bimbingan, penguji, tugas tambahan, kegiatan BKD, dan realisasi LKD dosen pada sistem {{ $sistem->nama_institusi }}.
        @if (! empty($verifikasiUrl))
            <br>Tautan verifikasi data: <span class="ttd-url">{{ $verifikasiUrl }}</span>
        @endif
        Dicetak pada {{ now()->locale('id')->translatedFormat('d F Y H:i') }} WIB.
    </div>

    @php
        $penandatangan = [[
            'tempat_tanggal' => $kota.', '.now()->locale('id')->translatedFormat('d F Y'),
            'jabatan' => 'Kepala Biro Akademik / SDM',
            'nama' => '........................',
            'keterangan' => 'Mengetahui dan memverifikasi',
        ]];
    @endphp
    @include('partials.ttd', [
        'qrDataUri' => $qrDataUri ?? null,
        'verifikasiUrl' => null,
        'penandatangan' => $penandatangan,
        'labelQr' => 'Verifikasi Rekap BKD',
    ])
@endsection
