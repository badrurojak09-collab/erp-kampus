@extends('layouts.cetak')

@section('judul', $judul ?? 'Laporan Pengajaran Dosen')

@section('konten')
    @php
        $sistem = \App\Models\PengaturanSistem::aktif();
        $dok = $sistem->dokumenConfig();
    @endphp

    @include('partials.kop', ['kopSistem' => $sistem, 'dok' => $dok])

    <div class="judul-blok">
        <h1>{{ $judul ?? 'Laporan Pengajaran Dosen' }}</h1>
        <p class="judul-keterangan">{{ $keterangan ?? '' }}</p>
    </div>

    <table class="ringkasan" style="margin-bottom:10px">
        <tr>
            @if (! ($modeSaya ?? false))
                <td style="width:25%">
                    <p class="label">Total Dosen</p>
                    <p class="nilai">{{ number_format($ringkasan['total_dosen'] ?? 0, 0, ',', '.') }}</p>
                </td>
            @endif
            <td style="width:{{ ($modeSaya ?? false) ? '25%' : '18%' }}">
                <p class="label">Total Kelas</p>
                <p class="nilai">{{ number_format($ringkasan['total_kelas'] ?? 0, 0, ',', '.') }}</p>
            </td>
            <td style="width:{{ ($modeSaya ?? false) ? '25%' : '18%' }}">
                <p class="label">Total SKS</p>
                <p class="nilai">{{ number_format($ringkasan['total_sks'] ?? 0, 0, ',', '.') }}</p>
            </td>
            <td style="width:{{ ($modeSaya ?? false) ? '25%' : '19%' }}">
                <p class="label">Total Mahasiswa</p>
                <p class="nilai">{{ number_format($ringkasan['total_mahasiswa'] ?? 0, 0, ',', '.') }}</p>
            </td>
            <td style="width:{{ ($modeSaya ?? false) ? '25%' : '20%' }}">
                <p class="label">Rata-rata Kehadiran</p>
                <p class="nilai">{{ $ringkasan['rata_rata_kehadiran'] !== null ? number_format($ringkasan['rata_rata_kehadiran'], 2, ',', '.').'%' : '-' }}</p>
            </td>
        </tr>
    </table>

    @forelse ($grupDosen ?? [] as $grup)
        @php
            $dosen = $grup['dosen'];
            $ringkasDosen = $grup['ringkasan'];
        @endphp

        <div class="bagian-judul" style="margin-top:12px">
            {{ $dosen->nama }} &middot; NIDN {{ $dosen->nidn }}
        </div>
        <p class="teks-kecil" style="margin:0 0 4px">
            {{ $dosen->prodi?->nama ?? '-' }} &middot; {{ $dosen->jabatan_akademik }} ({{ $dosen->pendidikan_terakhir }})
        </p>

        <table class="tabel-data" style="font-size:8pt">
            <thead>
                <tr>
                    <th>Kelas</th>
                    <th>Kode MK</th>
                    <th>Mata Kuliah</th>
                    <th class="tengah">SKS</th>
                    <th>Prodi</th>
                    <th>Hari / Jam</th>
                    <th class="kanan">Mhs</th>
                    <th class="kanan">Pert.</th>
                    <th class="kanan">Hadir (%)</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($grup['baris'] as $baris)
                    <tr>
                        <td class="kode">{{ $baris['kode_kelas'] }}</td>
                        <td class="kode">{{ $baris['mata_kuliah_kode'] }}</td>
                        <td>{{ $baris['mata_kuliah_nama'] }}</td>
                        <td class="tengah">{{ $baris['sks'] }}</td>
                        <td>{{ $baris['prodi'] }}</td>
                        <td>{{ $baris['hari_jam'] }}</td>
                        <td class="kanan">{{ number_format($baris['jumlah_mahasiswa'], 0, ',', '.') }}</td>
                        <td class="kanan">{{ number_format($baris['jumlah_pertemuan'], 0, ',', '.') }}</td>
                        <td class="kanan">{{ $baris['persentase_kehadiran'] !== null ? number_format($baris['persentase_kehadiran'], 2, ',', '.').'%' : '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="3">Ringkasan {{ number_format($ringkasDosen['total_kelas'], 0, ',', '.') }} kelas</td>
                    <td class="tengah">{{ number_format($ringkasDosen['total_sks'], 0, ',', '.') }}</td>
                    <td colspan="2"></td>
                    <td class="kanan">{{ number_format($ringkasDosen['total_mahasiswa'], 0, ',', '.') }}</td>
                    <td></td>
                    <td class="kanan">{{ $ringkasDosen['rata_rata_kehadiran'] !== null ? number_format($ringkasDosen['rata_rata_kehadiran'], 2, ',', '.').'%' : '-' }}</td>
                </tr>
            </tfoot>
        </table>
    @empty
        <div class="kotak" style="text-align:center">Belum ada data pengajaran sesuai filter yang dipilih.</div>
    @endforelse

    <p class="teks-kecil" style="margin-top:10px">Dicetak pada {{ now()->locale('id')->translatedFormat('d F Y H:i') }} WIB.</p>
@endsection
