@extends('layouts.cetak')

@section('judul', $judul ?? 'Laporan Pengajaran Dosen')

@section('konten')
    @php
        $sistem = \App\Models\PengaturanSistem::aktif();
        $dok = $sistem->dokumenConfig();
        $bagian = $bagian ?? 'pengajaran';
        $labelBagian = \App\Services\LaporanPengajarService::BAGIAN[$bagian] ?? 'Pengajaran';
    @endphp

    @include('partials.kop', ['kopSistem' => $sistem, 'dok' => $dok])

    <div class="judul-blok">
        <h1>{{ $judul ?? 'Laporan Pengajaran Dosen' }}</h1>
        <p class="judul-keterangan">{{ $keterangan ?? '' }}</p>
    </div>

    @if ($bagian === 'pengajaran')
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
    @elseif ($bagian === 'bimbingan')
        @php
            $totalAktif = (int) collect($grupDosen ?? [])->sum(fn ($grup) => $grup['ringkasan']['total_aktif']);
            $totalSelesai = (int) collect($grupDosen ?? [])->sum(fn ($grup) => $grup['ringkasan']['total_selesai']);
            $totalSesi = (int) collect($grupDosen ?? [])->sum(fn ($grup) => $grup['ringkasan']['sesi_disetujui']);
            $totalBimbingan = (int) collect($grupDosen ?? [])->sum(fn ($grup) => $grup['ringkasan']['total_bimbingan']);
        @endphp
        <table class="ringkasan" style="margin-bottom:10px">
            <tr>
                <td>
                    <p class="label">Bimbingan Aktif</p>
                    <p class="nilai">{{ number_format($totalAktif, 0, ',', '.') }}</p>
                </td>
                <td>
                    <p class="label">Bimbingan Selesai</p>
                    <p class="nilai">{{ number_format($totalSelesai, 0, ',', '.') }}</p>
                </td>
                <td>
                    <p class="label">Sesi Disetujui</p>
                    <p class="nilai">{{ number_format($totalSesi, 0, ',', '.') }}</p>
                </td>
                <td>
                    <p class="label">Total Mahasiswa</p>
                    <p class="nilai">{{ number_format($totalBimbingan, 0, ',', '.') }}</p>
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
                {{ $dosen->prodi?->nama ?? '-' }} &middot; {{ $dosen->jabatan_akademik ?? '-' }}
                &middot; {{ $ringkasDosen['total_aktif'] }} aktif, {{ $ringkasDosen['total_selesai'] }} selesai
                &middot; {{ $ringkasDosen['sesi_disetujui'] }} sesi disetujui
            </p>

            <table class="tabel-data" style="font-size:8pt">
                <thead>
                    <tr>
                        <th>NIM</th>
                        <th>Nama Mahasiswa</th>
                        <th>Judul Skripsi</th>
                        <th>Peran</th>
                        <th>Status</th>
                        <th class="kanan">Sesi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($grup['baris'] as $item)
                        <tr>
                            <td class="kode">{{ $item['nim'] }}</td>
                            <td>{{ $item['nama'] }}</td>
                            <td>{{ $item['judul'] }}</td>
                            <td>{{ $item['peran'] }}</td>
                            <td>{{ $item['status_label'] }}</td>
                            <td class="kanan">{{ $item['sesi_disetujui'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @empty
            <div class="kotak" style="text-align:center">Belum ada data bimbingan sesuai filter yang dipilih.</div>
        @endforelse
    @elseif ($bagian === 'penguji')
        @php
            $totalSidang = (int) collect($grupDosen ?? [])->sum(fn ($grup) => $grup['ringkasan']['total_sidang']);
            $totalDitugaskan = (int) collect($grupDosen ?? [])->sum(fn ($grup) => $grup['ringkasan']['total_ditugaskan']);
        @endphp
        <table class="ringkasan" style="margin-bottom:10px">
            <tr>
                <td>
                    <p class="label">Dosen Terlibat</p>
                    <p class="nilai">{{ number_format(collect($grupDosen ?? [])->count(), 0, ',', '.') }}</p>
                </td>
                <td>
                    <p class="label">Sidang Diuji</p>
                    <p class="nilai">{{ number_format($totalSidang, 0, ',', '.') }}</p>
                </td>
                <td>
                    <p class="label">Mahasiswa Ditugaskan</p>
                    <p class="nilai">{{ number_format($totalDitugaskan, 0, ',', '.') }}</p>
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
                {{ $dosen->prodi?->nama ?? '-' }} &middot; {{ $ringkasDosen['total_sidang'] }} sidang diuji
                &middot; {{ $ringkasDosen['total_ditugaskan'] }} penugasan
            </p>

            <table class="tabel-data" style="font-size:8pt">
                <thead>
                    <tr>
                        <th>NIM</th>
                        <th>Nama Mahasiswa</th>
                        <th>Judul Skripsi</th>
                        <th>Peran</th>
                        <th>Tanggal Sidang</th>
                        <th class="kanan">Nilai</th>
                        <th>Huruf</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($grup['baris'] as $item)
                        <tr>
                            <td class="kode">{{ $item['nim'] }}</td>
                            <td>{{ $item['nama'] }}</td>
                            <td>{{ $item['judul'] }}</td>
                            <td>{{ $item['peran'] }}</td>
                            <td>{{ $item['tanggal_sidang'] ?? '-' }}</td>
                            <td class="kanan">{{ $item['nilai_akhir'] !== null ? number_format($item['nilai_akhir'], 2, ',', '.') : '-' }}</td>
                            <td>{{ $item['nilai_huruf'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @empty
            <div class="kotak" style="text-align:center">Belum ada data penguji sesuai filter yang dipilih.</div>
        @endforelse
    @else
        @php
            $totalStruktural = (int) collect($grupDosen ?? [])->sum(fn ($grup) => $grup['ringkasan']['jumlah_struktural_aktif']);
            $totalRiwayat = (int) collect($grupDosen ?? [])->sum(fn ($grup) => $grup['ringkasan']['jumlah_riwayat']);
        @endphp
        <table class="ringkasan" style="margin-bottom:10px">
            <tr>
                <td>
                    <p class="label">Dosen</p>
                    <p class="nilai">{{ number_format(collect($grupDosen ?? [])->count(), 0, ',', '.') }}</p>
                </td>
                <td>
                    <p class="label">Jabatan Struktural Aktif</p>
                    <p class="nilai">{{ number_format($totalStruktural, 0, ',', '.') }}</p>
                </td>
                <td>
                    <p class="label">Riwayat Jabatan</p>
                    <p class="nilai">{{ number_format($totalRiwayat, 0, ',', '.') }}</p>
                </td>
            </tr>
        </table>

        @forelse ($grupDosen ?? [] as $grup)
            @php
                $dosen = $grup['dosen'];
                $ringkasDosen = $grup['ringkasan'];
                $unitKerja = $grup['unit_kerja'] ?? $dosen->pegawai?->unitKerja?->nama ?? '-';
            @endphp
            <div class="bagian-judul" style="margin-top:12px">
                {{ $dosen->nama }} &middot; NIDN {{ $dosen->nidn }}
            </div>
            <p class="teks-kecil" style="margin:0 0 4px">
                {{ $dosen->prodi?->nama ?? '-' }} &middot; {{ $dosen->jabatan_akademik ?? '-' }}
                &middot; Unit kerja: {{ $unitKerja }}
                &middot; Struktural aktif: {{ $ringkasDosen['struktural_aktif'] }}
            </p>

            <table class="tabel-data" style="font-size:8pt">
                <thead>
                    <tr>
                        <th>Jabatan</th>
                        <th>Unit Kerja</th>
                        <th>Tanggal Mulai</th>
                        <th>Tanggal Selesai</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($grup['baris'] as $item)
                        <tr>
                            <td>{{ $item['jabatan'] }}</td>
                            <td>{{ $item['unit_kerja'] }}</td>
                            <td>{{ $item['tanggal_mulai'] }}</td>
                            <td>{{ $item['tanggal_selesai'] }}</td>
                            <td>{{ $item['status_label'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="text-align:center">Belum ada riwayat jabatan struktural.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        @empty
            <div class="kotak" style="text-align:center">Belum ada data tugas tambahan sesuai filter yang dipilih.</div>
        @endforelse
    @endif

    <p class="teks-kecil" style="margin-top:10px">Dicetak pada {{ now()->locale('id')->translatedFormat('d F Y H:i') }} WIB.</p>
@endsection
