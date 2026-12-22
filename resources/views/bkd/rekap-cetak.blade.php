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
            <td style="width:20%"><p class="label">SKS Penelitian</p><p class="nilai">{{ number_format($hasil['ringkasan']['sks_penelitian'], 2, ',', '.') }}</p></td>
            <td style="width:20%"><p class="label">SKS Pengabdian</p><p class="nilai">{{ number_format($hasil['ringkasan']['sks_pengabdian'], 2, ',', '.') }}</p></td>
            <td style="width:20%"><p class="label">Total SKS</p><p class="nilai">{{ number_format($hasil['ringkasan']['total_sks'], 2, ',', '.') }}</p></td>
        </tr>
    </table>

    <table class="tabel-data" style="font-size:8pt">
        <thead>
            <tr>
                <th>NIDN</th>
                <th>Nama Dosen</th>
                <th>Program Studi</th>
                <th>Jabatan Akademik</th>
                <th class="kanan">Pengajaran</th>
                <th class="kanan">Penelitian</th>
                <th class="kanan">Pengabdian</th>
                <th class="kanan">Penunjang</th>
                <th class="kanan">Total SKS</th>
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
                    <td class="kanan">{{ number_format($item['sks_penelitian'], 2, ',', '.') }}</td>
                    <td class="kanan">{{ number_format($item['sks_pengabdian'], 2, ',', '.') }}</td>
                    <td class="kanan">{{ number_format($item['sks_penunjang'], 2, ',', '.') }}</td>
                    <td class="kanan">{{ number_format($item['total_sks'], 2, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="9" class="tengah">Belum ada data dosen atau kegiatan BKD sesuai filter.</td></tr>
            @endforelse
        </tbody>
        @if ($hasil['baris']->isNotEmpty())
            <tfoot>
                <tr>
                    <td colspan="4">TOTAL ({{ number_format($hasil['ringkasan']['total_dosen'], 0, ',', '.') }} dosen)</td>
                    <td class="kanan">{{ number_format($hasil['ringkasan']['sks_pengajaran'], 2, ',', '.') }}</td>
                    <td class="kanan">{{ number_format($hasil['ringkasan']['sks_penelitian'], 2, ',', '.') }}</td>
                    <td class="kanan">{{ number_format($hasil['ringkasan']['sks_pengabdian'], 2, ',', '.') }}</td>
                    <td class="kanan">{{ number_format($hasil['ringkasan']['sks_penunjang'], 2, ',', '.') }}</td>
                    <td class="kanan">{{ number_format($hasil['ringkasan']['total_sks'], 2, ',', '.') }}</td>
                </tr>
            </tfoot>
        @endif
    </table>

    <div class="kotak kotak-tegas" style="margin-top:10px">
        <strong>Catatan Verifikasi:</strong>
        Rekap BKD ini disusun dari data pengajaran dan kegiatan BKD dosen pada sistem {{ $sistem->nama_institusi }}.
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
