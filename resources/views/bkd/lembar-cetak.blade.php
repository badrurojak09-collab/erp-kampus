@extends('layouts.cetak')

@section('judul', 'Lembar BKD '.($dosen?->nama ?? ''))

@section('konten')
    @php
        $sistem = \App\Models\PengaturanSistem::aktif();
        $dok = $sistem->dokumenConfig();
        $kota = $sistem->alamat ? trim(explode(',', $sistem->alamat)[count(explode(',', $sistem->alamat)) - 1]) : 'Bandung';
        $ringkas = $data['ringkasan'] ?? ['sks_pengajaran' => 0, 'sks_penelitian' => 0, 'sks_pengabdian' => 0, 'sks_penunjang' => 0, 'total_sks' => 0];
        $dosenData = $dosen;
    @endphp

    @include('partials.kop', ['kopSistem' => $sistem, 'dok' => $dok])

    <div class="judul-blok">
        <h1>Lembar Beban Kerja Dosen (BKD)</h1>
        <p class="judul-keterangan">
            {{ $tahun_akademik?->label ?? 'Semua Tahun Akademik' }}
        </p>
    </div>

    <table class="tabel-identitas">
        <tr><td class="label">NIDN</td><td class="titik">:</td><td>{{ $dosenData?->nidn ?? '-' }}</td></tr>
        <tr><td class="label">Nama Dosen</td><td class="titik">:</td><td><strong>{{ $dosenData?->nama ?? '-' }}</strong></td></tr>
        <tr><td class="label">Program Studi</td><td class="titik">:</td><td>{{ $dosenData?->prodi?->nama ?? '-' }}</td></tr>
        <tr><td class="label">Jabatan Akademik</td><td class="titik">:</td><td>{{ $dosenData?->jabatan_akademik ?? '-' }}</td></tr>
        <tr><td class="label">Unit Kerja</td><td class="titik">:</td><td>{{ $data['unit_kerja'] ?? '-' }}</td></tr>
        <tr><td class="label">Jabatan Struktural Aktif</td><td class="titik">:</td><td>{{ $data['jabatan_struktural_aktif'] ?? '-' }}</td></tr>
    </table>

    <h2 class="bagian-judul">Ringkasan SKS</h2>
    <table class="ringkasan" style="margin-bottom:8px">
        <tr>
            <td style="width:20%"><p class="label">Pengajaran</p><p class="nilai">{{ number_format($ringkas['sks_pengajaran'], 2, ',', '.') }}</p></td>
            <td style="width:20%"><p class="label">Penelitian</p><p class="nilai">{{ number_format($ringkas['sks_penelitian'], 2, ',', '.') }}</p></td>
            <td style="width:20%"><p class="label">Pengabdian</p><p class="nilai">{{ number_format($ringkas['sks_pengabdian'], 2, ',', '.') }}</p></td>
            <td style="width:20%"><p class="label">Penunjang</p><p class="nilai">{{ number_format($ringkas['sks_penunjang'], 2, ',', '.') }}</p></td>
            <td style="width:20%"><p class="label">Total SKS</p><p class="nilai">{{ number_format($ringkas['total_sks'], 2, ',', '.') }}</p></td>
        </tr>
    </table>

    <h2 class="bagian-judul">A. Pengajaran</h2>
    <table class="tabel-data" style="font-size:8pt">
        <thead>
            <tr>
                <th>Kode MK</th>
                <th>Mata Kuliah</th>
                <th>Kelas</th>
                <th class="tengah">SKS</th>
                <th>Prodi</th>
                <th>Hari / Jam</th>
                <th class="kanan">Mhs</th>
                <th class="kanan">Hadir (%)</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($data['pengajaran']['baris'] ?? [] as $item)
                <tr>
                    <td class="kode">{{ $item['mata_kuliah_kode'] }}</td>
                    <td>{{ $item['mata_kuliah_nama'] }}</td>
                    <td>{{ $item['kode_kelas'] }}</td>
                    <td class="tengah">{{ $item['sks'] }}</td>
                    <td>{{ $item['prodi'] }}</td>
                    <td>{{ $item['hari_jam'] }}</td>
                    <td class="kanan">{{ number_format($item['jumlah_mahasiswa'], 0, ',', '.') }}</td>
                    <td class="kanan">{{ $item['persentase_kehadiran'] !== null ? number_format($item['persentase_kehadiran'], 2, ',', '.').'%' : '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="tengah">Belum ada data pengajaran.</td></tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <td colspan="3">Total Pengajaran</td>
                <td class="tengah">{{ number_format($ringkas['sks_pengajaran'], 0, ',', '.') }}</td>
                <td colspan="4"></td>
            </tr>
        </tfoot>
    </table>

    <h2 class="bagian-judul">B. Bimbingan Skripsi</h2>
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
            @forelse ($data['bimbingan']['baris'] ?? [] as $item)
                <tr>
                    <td class="kode">{{ $item['nim'] }}</td>
                    <td>{{ $item['nama'] }}</td>
                    <td>{{ $item['judul'] }}</td>
                    <td>{{ $item['peran'] }}</td>
                    <td>{{ $item['status_label'] }}</td>
                    <td class="kanan">{{ $item['sesi_disetujui'] }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="tengah">Belum ada data bimbingan.</td></tr>
            @endforelse
        </tbody>
    </table>
    <p class="teks-kecil" style="margin:0 0 6px">
        Aktif: {{ $data['bimbingan']['ringkasan']['total_aktif'] ?? 0 }} mahasiswa &middot;
        Selesai: {{ $data['bimbingan']['ringkasan']['total_selesai'] ?? 0 }} mahasiswa &middot;
        Sesi bimbingan disetujui: {{ $data['bimbingan']['ringkasan']['sesi_disetujui'] ?? 0 }}
    </p>

    <h2 class="bagian-judul">C. Penguji Sidang</h2>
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
            @forelse ($data['penguji']['baris'] ?? [] as $item)
                <tr>
                    <td class="kode">{{ $item['nim'] }}</td>
                    <td>{{ $item['nama'] }}</td>
                    <td>{{ $item['judul'] }}</td>
                    <td>{{ $item['peran'] }}</td>
                    <td>{{ $item['tanggal_sidang'] ?? '-' }}</td>
                    <td class="kanan">{{ $item['nilai_akhir'] !== null ? number_format($item['nilai_akhir'], 2, ',', '.') : '-' }}</td>
                    <td>{{ $item['nilai_huruf'] }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="tengah">Belum ada data penguji.</td></tr>
            @endforelse
        </tbody>
    </table>
    <p class="teks-kecil" style="margin:0 0 6px">
        Sidang diuji: {{ $data['penguji']['ringkasan']['total_sidang'] ?? 0 }} &middot;
        Total penugasan penguji: {{ $data['penguji']['ringkasan']['total_ditugaskan'] ?? 0 }}
    </p>

    <h2 class="bagian-judul">D. Tugas Tambahan</h2>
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
            @forelse ($data['tugas']['baris'] ?? [] as $item)
                <tr>
                    <td>{{ $item['jabatan'] }}</td>
                    <td>{{ $item['unit_kerja'] }}</td>
                    <td>{{ $item['tanggal_mulai'] }}</td>
                    <td>{{ $item['tanggal_selesai'] }}</td>
                    <td>{{ $item['status_label'] }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="tengah">Belum ada riwayat jabatan struktural.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2 class="bagian-judul">E. Kegiatan BKD Mandiri</h2>
    @foreach (\App\Models\BkdKegiatan::JENIS as $jenis => $label)
        @php
            $items = $data['kegiatan_per_jenis'][$jenis] ?? collect();
            $totalJenis = (float) $items->sum('jumlah_sks');
        @endphp
        <p class="teks-tebal" style="margin:6px 0 2px;font-size:8.8pt">{{ $label }} ({{ number_format($totalJenis, 2, ',', '.') }} SKS)</p>
        <table class="tabel-data" style="font-size:8pt">
            <thead>
                <tr>
                    <th>Judul Kegiatan</th>
                    <th>Peran</th>
                    <th class="kanan">SKS</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $kegiatan)
                    <tr>
                        <td>{{ $kegiatan->judul }}</td>
                        <td>{{ $kegiatan->peran }}</td>
                        <td class="kanan">{{ number_format((float) $kegiatan->jumlah_sks, 2, ',', '.') }}</td>
                        <td>{{ $kegiatan->keterangan ?: '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="tengah">Belum ada kegiatan {{ strtolower($label) }}.</td></tr>
                @endforelse
            </tbody>
        </table>
    @endforeach

    <div class="kotak kotak-tegas" style="margin-top:10px">
        <strong>Catatan Verifikasi:</strong>
        Lembar BKD ini disusun dari data pengajaran, bimbingan, penguji, tugas tambahan, dan kegiatan BKD dosen pada sistem
        {{ $sistem->nama_institusi }}. Keabsahan data diverifikasi oleh Program Studi {{ $dosenData?->prodi?->nama ?? '-' }}.
        @if (! empty($verifikasiUrl))
            <br>Tautan verifikasi data: <span class="ttd-url">{{ $verifikasiUrl }}</span>
        @endif
        Dicetak pada {{ now()->locale('id')->translatedFormat('d F Y H:i') }} WIB.
    </div>

    @php
        $penandatangan = [
            [
                'tempat_tanggal' => $kota.', '.now()->locale('id')->translatedFormat('d F Y'),
                'jabatan' => 'Dosen yang bersangkutan',
                'nama' => $dosenData?->nama ?? '........................',
                'keterangan' => 'NIDN '.($dosenData?->nidn ?? '........................'),
            ],
            [
                'tempat_tanggal' => null,
                'jabatan' => 'Ketua Program Studi '.($dosenData?->prodi?->nama ?? ''),
                'nama' => '........................',
                'keterangan' => 'Mengetahui dan memverifikasi',
            ],
        ];
    @endphp
    @include('partials.ttd', [
        'qrDataUri' => $qrDataUri ?? null,
        'verifikasiUrl' => null,
        'penandatangan' => $penandatangan,
        'labelQr' => 'Verifikasi Lembar BKD',
    ])
@endsection
