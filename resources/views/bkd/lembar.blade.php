@extends('layouts.app')

@section('judul', 'Lembar BKD dan LKD')

@section('konten')
    <div class="space-y-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <div class="mb-3 flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Lembar Beban Kerja Dosen (BKD) dan Lembar Kinerja Dosen (LKD)</h2>
                    <p class="mt-0.5 text-xs text-slate-600 sm:text-sm">
                        Rencana BKD (pengajaran, bimbingan, penguji, tugas tambahan, kegiatan BKD) dan realisasi LKD yang diverifikasi asesor per dosen per semester.
                    </p>
                    <p class="mt-1 text-xs text-slate-500">{{ $keteranganFilter }}</p>
                </div>

                @if ($dosen !== null && $data !== null)
                    <div class="flex flex-wrap gap-2">
                        <a href="{{ route('bkd.lembar.cetak', array_filter(['dosen_id' => $dosen->id, 'tahun_akademik_id' => $filter['tahun_akademik_id']], fn ($n) => $n !== null)) }}"
                           target="_blank" rel="noopener"
                           class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-700 px-3.5 py-2 text-xs font-semibold text-white hover:bg-emerald-800 sm:text-sm">
                            Cetak
                        </a>
                        <a href="{{ route('bkd.lembar.pdf', array_filter(['dosen_id' => $dosen->id, 'tahun_akademik_id' => $filter['tahun_akademik_id']], fn ($n) => $n !== null)) }}"
                           class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-300 bg-emerald-50 px-3.5 py-2 text-xs font-semibold text-emerald-800 hover:bg-emerald-100 sm:text-sm">
                            Unduh PDF
                        </a>
                    </div>
                @endif
            </div>

            <form method="GET" action="{{ route('bkd.lembar') }}" class="flex flex-wrap items-end gap-2">
                @if ($bolehPilihDosen)
                    <div class="w-full sm:w-auto">
                        <label for="dosen_id" class="mb-1 block text-xs font-medium text-slate-600">Dosen</label>
                        <select id="dosen_id" name="dosen_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm sm:w-64">
                            <option value="">Pilih Dosen</option>
                            @foreach ($daftarDosen as $item)
                                <option value="{{ $item->id }}" @selected($filter['dosen_id'] === $item->id)>
                                    {{ $item->nama }} ({{ $item->nidn }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div class="w-full sm:w-auto">
                    <label for="tahun_akademik_id" class="mb-1 block text-xs font-medium text-slate-600">Tahun Akademik</label>
                    <select id="tahun_akademik_id" name="tahun_akademik_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm sm:w-52">
                        <option value="">Semua Tahun Akademik</option>
                        @foreach ($tahunAkademik as $item)
                            <option value="{{ $item->id }}" @selected($filter['tahun_akademik_id'] === $item->id)>
                                {{ $item->label }}{{ $item->is_aktif ? ' (Aktif)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex gap-2">
                    <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Tampilkan</button>
                    <a href="{{ route('bkd.lembar') }}" class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Reset</a>
                </div>
            </form>
        </div>

        @if ($hanyaDosen && $dosen === null)
            <div class="rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm text-amber-800">
                Akun ini belum terhubung ke data dosen. Silakan hubungi admin akademik atau admin SDM.
            </div>
        @elseif ($dosen === null)
            <div class="rounded-2xl border border-slate-200 bg-white px-5 py-12 text-center shadow-sm">
                <p class="text-sm font-medium text-slate-700">Pilih dosen dan tahun akademik untuk menampilkan Lembar BKD dan LKD.</p>
            </div>
        @elseif ($data !== null)
            @php
                $dosenData = $data['dosen'];
                $ringkas = $data['ringkasan'];
            @endphp

            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                <h3 class="text-sm font-semibold text-slate-900">Identitas Dosen</h3>
                <dl class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <dt class="text-xs uppercase tracking-wide text-slate-500">NIDN</dt>
                        <dd class="mt-0.5 font-mono text-sm font-semibold text-slate-900">{{ $dosenData->nidn }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs uppercase tracking-wide text-slate-500">Nama</dt>
                        <dd class="mt-0.5 text-sm font-semibold text-slate-900">{{ $dosenData->nama }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs uppercase tracking-wide text-slate-500">Program Studi</dt>
                        <dd class="mt-0.5 text-sm text-slate-800">{{ $dosenData->prodi?->nama ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs uppercase tracking-wide text-slate-500">Jabatan Akademik</dt>
                        <dd class="mt-0.5 text-sm text-slate-800">{{ $dosenData->jabatan_akademik ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs uppercase tracking-wide text-slate-500">Unit Kerja</dt>
                        <dd class="mt-0.5 text-sm text-slate-800">{{ $data['unit_kerja'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs uppercase tracking-wide text-slate-500">Jabatan Struktural Aktif</dt>
                        <dd class="mt-0.5 text-sm text-slate-800">{{ $data['jabatan_struktural_aktif'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs uppercase tracking-wide text-slate-500">Tahun Akademik</dt>
                        <dd class="mt-0.5 text-sm text-slate-800">{{ $data['tahun_akademik']?->label ?? 'Semua Tahun Akademik' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs uppercase tracking-wide text-slate-500">Ketua Program Studi</dt>
                        <dd class="mt-0.5 text-sm text-slate-800">
                            {{ $dosenData->prodi?->ketua_prodi_lengkap ?: '........................' }}
                            @if ($dosenData->prodi?->ketua_prodi_nidn)
                                <span class="block font-mono text-xs text-slate-500">NIDN/NIP {{ $dosenData->prodi->ketua_prodi_nidn }}</span>
                            @endif
                        </dd>
                    </div>
                </dl>
            </div>

            @php
                $warnaStatus = match ($ringkas['status_beban']) {
                    'kurang' => 'border-amber-200 bg-amber-50 text-amber-900',
                    'lebih' => 'border-rose-200 bg-rose-50 text-rose-900',
                    default => 'border-emerald-200 bg-emerald-50 text-emerald-900',
                };
            @endphp
            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <div class="dashboard-stat rounded-2xl border border-emerald-200 bg-emerald-50 p-4 shadow-sm">
                    <p class="text-xs font-medium uppercase tracking-wide text-emerald-800">Total SKS</p>
                    <p class="mt-1 text-xl font-bold text-emerald-800 sm:text-2xl">{{ number_format($ringkas['total_sks'], 2, ',', '.') }}</p>
                    <p class="mt-0.5 text-xs text-emerald-700">Pengajaran + kegiatan BKD + bimbingan + penguji + tugas tambahan</p>
                </div>
                <div class="dashboard-stat rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">SKS Pengajaran</p>
                    <p class="mt-1 text-xl font-bold text-slate-900 sm:text-2xl">{{ number_format($ringkas['sks_pengajaran'], 2, ',', '.') }}</p>
                    <p class="mt-0.5 text-xs text-slate-500">{{ number_format($data['pengajaran']['ringkasan']['total_kelas'] ?? 0, 0, ',', '.') }} kelas</p>
                </div>
                <div class="dashboard-stat rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">SKS Bimbingan</p>
                    <p class="mt-1 text-xl font-bold text-slate-900 sm:text-2xl">{{ number_format($ringkas['sks_bimbingan'], 2, ',', '.') }}</p>
                    <p class="mt-0.5 text-xs text-slate-500">
                        Pembimbing 1: {{ $ringkas['jumlah_pembimbing1'] }} mhs ({{ number_format($ringkas['sks_pembimbing1'], 2, ',', '.') }}) &middot;
                        Pembimbing 2: {{ $ringkas['jumlah_pembimbing2'] }} mhs ({{ number_format($ringkas['sks_pembimbing2'], 2, ',', '.') }})
                    </p>
                </div>
                <div class="dashboard-stat rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">SKS Penguji</p>
                    <p class="mt-1 text-xl font-bold text-slate-900 sm:text-2xl">{{ number_format($ringkas['sks_penguji'], 2, ',', '.') }}</p>
                    <p class="mt-0.5 text-xs text-slate-500">{{ $ringkas['jumlah_penguji_sidang'] }} mahasiswa sudah sidang</p>
                </div>
                <div class="dashboard-stat rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">SKS Tugas Tambahan</p>
                    <p class="mt-1 text-xl font-bold text-slate-900 sm:text-2xl">{{ number_format($ringkas['sks_tugas'], 2, ',', '.') }}</p>
                    <p class="mt-0.5 text-xs text-slate-500">{{ $ringkas['tugas_struktural_aktif'] }} jabatan struktural aktif</p>
                </div>
                <div class="dashboard-stat rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">SKS Penelitian</p>
                    <p class="mt-1 text-xl font-bold text-slate-900 sm:text-2xl">{{ number_format($ringkas['sks_penelitian'], 2, ',', '.') }}</p>
                    <p class="mt-0.5 text-xs text-slate-500">{{ $data['kegiatan_per_jenis']['penelitian']->count() }} kegiatan</p>
                </div>
                <div class="dashboard-stat rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">SKS Pengabdian</p>
                    <p class="mt-1 text-xl font-bold text-slate-900 sm:text-2xl">{{ number_format($ringkas['sks_pengabdian'], 2, ',', '.') }}</p>
                    <p class="mt-0.5 text-xs text-slate-500">{{ $data['kegiatan_per_jenis']['pengabdian']->count() }} kegiatan</p>
                </div>
                <div class="dashboard-stat rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">SKS Penunjang</p>
                    <p class="mt-1 text-xl font-bold text-slate-900 sm:text-2xl">{{ number_format($ringkas['sks_penunjang'], 2, ',', '.') }}</p>
                    <p class="mt-0.5 text-xs text-slate-500">{{ $data['kegiatan_per_jenis']['penunjang']->count() }} kegiatan</p>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border {{ $warnaStatus }} p-4 shadow-sm">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide">Status Beban Semester</p>
                    <p class="mt-0.5 text-xs">Info status berdasarkan batas minimal {{ number_format($ringkas['batas_min_sks'], 0, ',', '.') }} SKS dan maksimal {{ number_format($ringkas['batas_maks_sks'], 0, ',', '.') }} SKS per semester. Status ini tidak memblokir data.</p>
                </div>
                <span class="rounded-full border border-current px-3 py-1 text-sm font-bold">{{ $ringkas['status_beban_label'] }}</span>
            </div>

            @if (! empty($ringkas['peringatan_pembimbing_utama']))
                <div class="rounded-2xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                    <strong>Peringatan:</strong> {{ $ringkas['peringatan_pembimbing_utama'] }}
                </div>
            @endif

            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 bg-slate-50 px-5 py-3">
                    <h3 class="text-sm font-semibold text-slate-900">A. Pengajaran</h3>
                    <span class="text-xs text-slate-500">{{ number_format($data['pengajaran']['ringkasan']['total_kelas'] ?? 0, 0, ',', '.') }} kelas &middot; {{ number_format($data['pengajaran']['ringkasan']['total_sks'] ?? 0, 0, ',', '.') }} SKS</span>
                </div>
                <p class="tabel-petunjuk">Geser tabel ke samping untuk melihat seluruh kolom.</p>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[860px] text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-4 py-3">Kode MK</th>
                                <th class="px-4 py-3">Mata Kuliah</th>
                                <th class="px-4 py-3">Kelas</th>
                                <th class="px-4 py-3 text-center">SKS</th>
                                <th class="px-4 py-3">Prodi</th>
                                <th class="px-4 py-3">Hari / Jam</th>
                                <th class="px-4 py-3 text-right">Mahasiswa</th>
                                <th class="px-4 py-3 text-right">Kehadiran</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($data['pengajaran']['baris'] as $item)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-4 py-3 font-mono text-xs text-slate-700">{{ $item['mata_kuliah_kode'] }}</td>
                                    <td class="px-4 py-3 font-medium text-slate-900">{{ $item['mata_kuliah_nama'] }}</td>
                                    <td class="px-4 py-3 text-slate-700">{{ $item['kode_kelas'] }}</td>
                                    <td class="px-4 py-3 text-center font-medium text-slate-800">{{ $item['sks'] }}</td>
                                    <td class="px-4 py-3 text-slate-600">{{ $item['prodi'] }}</td>
                                    <td class="px-4 py-3 text-slate-700">{{ $item['hari_jam'] }}</td>
                                    <td class="px-4 py-3 text-right text-slate-700">{{ number_format($item['jumlah_mahasiswa'], 0, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-right text-slate-700">{{ $item['persentase_kehadiran'] !== null ? number_format($item['persentase_kehadiran'], 2, ',', '.').'%' : '-' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="px-5 py-8 text-center text-slate-500">Belum ada data pengajaran.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 bg-slate-50 px-5 py-3">
                    <h3 class="text-sm font-semibold text-slate-900">B. Bimbingan Skripsi</h3>
                    <span class="text-xs text-slate-500">
                        {{ $data['bimbingan']['ringkasan']['total_aktif'] ?? 0 }} aktif &middot;
                        {{ $data['bimbingan']['ringkasan']['total_selesai'] ?? 0 }} selesai &middot;
                        {{ $data['bimbingan']['ringkasan']['sesi_disetujui'] ?? 0 }} sesi disetujui
                    </span>
                </div>
                <p class="tabel-petunjuk">Geser tabel ke samping untuk melihat seluruh kolom.</p>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[760px] text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-4 py-3">Mahasiswa</th>
                                <th class="px-4 py-3">Judul Skripsi</th>
                                <th class="px-4 py-3">Peran</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3 text-right">Sesi Disetujui</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($data['bimbingan']['baris'] as $item)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-4 py-3">
                                        <span class="font-medium text-slate-900">{{ $item['nama'] }}</span>
                                        <span class="block font-mono text-[11px] text-slate-500">{{ $item['nim'] }}</span>
                                    </td>
                                    <td class="px-4 py-3 text-slate-800">{{ $item['judul'] }}</td>
                                    <td class="px-4 py-3 text-xs text-slate-600">{{ $item['peran'] }}</td>
                                    <td class="px-4 py-3 text-xs text-slate-600">{{ $item['status_label'] }}</td>
                                    <td class="px-4 py-3 text-right text-slate-700">{{ $item['sesi_disetujui'] }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-5 py-8 text-center text-slate-500">Belum ada data bimbingan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 bg-slate-50 px-5 py-3">
                    <h3 class="text-sm font-semibold text-slate-900">C. Penguji Sidang</h3>
                    <span class="text-xs text-slate-500">
                        {{ $data['penguji']['ringkasan']['total_sidang'] ?? 0 }} sidang diuji &middot;
                        {{ $data['penguji']['ringkasan']['total_ditugaskan'] ?? 0 }} penugasan
                    </span>
                </div>
                <p class="tabel-petunjuk">Geser tabel ke samping untuk melihat seluruh kolom.</p>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[780px] text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-4 py-3">Mahasiswa</th>
                                <th class="px-4 py-3">Judul Skripsi</th>
                                <th class="px-4 py-3">Peran</th>
                                <th class="px-4 py-3">Tanggal Sidang</th>
                                <th class="px-4 py-3 text-right">Nilai</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($data['penguji']['baris'] as $item)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-4 py-3">
                                        <span class="font-medium text-slate-900">{{ $item['nama'] }}</span>
                                        <span class="block font-mono text-[11px] text-slate-500">{{ $item['nim'] }}</span>
                                    </td>
                                    <td class="px-4 py-3 text-slate-800">{{ $item['judul'] }}</td>
                                    <td class="px-4 py-3 text-xs text-slate-600">{{ $item['peran'] }}</td>
                                    <td class="px-4 py-3 text-slate-700">{{ $item['tanggal_sidang'] ?? '-' }}</td>
                                    <td class="px-4 py-3 text-right text-slate-700">
                                        {{ $item['nilai_akhir'] !== null ? number_format($item['nilai_akhir'], 2, ',', '.') : '-' }}
                                        {{ $item['nilai_huruf'] !== '-' ? ' ('.$item['nilai_huruf'].')' : '' }}
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-5 py-8 text-center text-slate-500">Belum ada data penguji.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 bg-slate-50 px-5 py-3">
                    <h3 class="text-sm font-semibold text-slate-900">D. Tugas Tambahan</h3>
                    <span class="text-xs text-slate-500">{{ $data['tugas']['ringkasan']['struktural_aktif'] ?? '-' }}</span>
                </div>
                <p class="tabel-petunjuk">Geser tabel ke samping untuk melihat seluruh kolom.</p>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[680px] text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-4 py-3">Jabatan</th>
                                <th class="px-4 py-3">Unit Kerja</th>
                                <th class="px-4 py-3">Tanggal Mulai</th>
                                <th class="px-4 py-3">Tanggal Selesai</th>
                                <th class="px-4 py-3">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($data['tugas']['baris'] as $item)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-4 py-3 font-medium text-slate-900">{{ $item['jabatan'] }}</td>
                                    <td class="px-4 py-3 text-slate-600">{{ $item['unit_kerja'] }}</td>
                                    <td class="px-4 py-3 text-slate-700">{{ $item['tanggal_mulai'] }}</td>
                                    <td class="px-4 py-3 text-slate-700">{{ $item['tanggal_selesai'] }}</td>
                                    <td class="px-4 py-3 text-xs text-slate-600">{{ $item['status_label'] }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-5 py-8 text-center text-slate-500">Belum ada riwayat jabatan struktural.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="text-sm font-semibold text-slate-900">E. Kegiatan BKD Mandiri</h3>
                    <div class="flex flex-wrap gap-2">
                        <a href="{{ route('bkd-kegiatan.index', ['dosen_id' => $dosenData->id]) }}"
                           class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Daftar Kegiatan</a>
                        <a href="{{ route('bkd-kegiatan.create') }}"
                           class="rounded-lg bg-emerald-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-800">Tambah Kegiatan</a>
                    </div>
                </div>

                @foreach ($daftarJenis as $jenis => $label)
                    @php
                        $items = $data['kegiatan_per_jenis'][$jenis] ?? collect();
                        $totalJenis = (float) $items->sum('jumlah_sks');
                    @endphp
                    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 bg-slate-50 px-5 py-3">
                            <h4 class="text-sm font-semibold text-slate-900">{{ $label }}</h4>
                            <span class="text-xs text-slate-500">{{ $items->count() }} kegiatan &middot; {{ number_format($totalJenis, 2, ',', '.') }} SKS</span>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-[760px] text-left text-sm">
                                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                                    <tr>
                                        <th class="px-4 py-3">Judul</th>
                                        <th class="px-4 py-3">Peran</th>
                                        <th class="px-4 py-3 text-right">SKS</th>
                                        <th class="px-4 py-3">Keterangan</th>
                                        <th class="px-4 py-3">Bukti</th>
                                        <th class="px-4 py-3 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @forelse ($items as $kegiatan)
                                        <tr class="hover:bg-slate-50">
                                            <td class="px-4 py-3 font-medium text-slate-900">{{ $kegiatan->judul }}</td>
                                            <td class="px-4 py-3 text-slate-700">{{ $kegiatan->peran }}</td>
                                            <td class="px-4 py-3 text-right text-slate-800">{{ number_format((float) $kegiatan->jumlah_sks, 2, ',', '.') }}</td>
                                            <td class="px-4 py-3 text-xs text-slate-600">{{ $kegiatan->keterangan ?: '-' }}</td>
                                            <td class="px-4 py-3">
                                                @if ($kegiatan->file_bukti)
                                                    <a href="{{ $kegiatan->bukti_url }}" target="_blank" rel="noopener" class="text-xs font-semibold text-emerald-700 hover:underline">Lihat</a>
                                                @else
                                                    <span class="text-xs text-slate-400">-</span>
                                                @endif
                                            </td>
                                            <td class="px-4 py-3 text-right">
                                                <a href="{{ route('bkd-kegiatan.edit', $kegiatan) }}" class="text-xs font-semibold text-emerald-700 hover:underline">Ubah</a>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="6" class="px-5 py-6 text-center text-slate-500">Belum ada kegiatan {{ strtolower($label) }}.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endforeach
            </div>

            @php
                $lkd = $data['lkd'] ?? collect();
                $lkdMemenuhi = $ringkas['lkd_sks_memenuhi'];
                $lkdTerpenuhi = $ringkas['lkd_sks_terpenuhi'];
                $lkdKinerjaLebih = $ringkas['lkd_sks_kinerja_lebih'];
            @endphp
            <div class="space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="text-sm font-semibold text-slate-900">F. Realisasi LKD (Lembar Kinerja Dosen)</h3>
                    <div class="flex flex-wrap gap-2">
                        <a href="{{ route('bkd.lkd.index', ['dosen_id' => $dosenData->id]) }}"
                           class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Daftar Kegiatan LKD</a>
                        @if ($adalahAsesorLkd)
                            <a href="{{ route('bkd.lkd.verifikasi.index', ['dosen_id' => $dosenData->id]) }}"
                               class="rounded-lg border border-emerald-300 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-800 hover:bg-emerald-100">Verifikasi LKD</a>
                        @endif
                        <a href="{{ route('bkd.lkd.create') }}"
                           class="rounded-lg bg-emerald-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-800">Tambah Realisasi</a>
                    </div>
                </div>

                <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    <div class="dashboard-stat rounded-2xl border border-emerald-200 bg-emerald-50 p-4 shadow-sm">
                        <p class="text-xs font-medium uppercase tracking-wide text-emerald-800">Pemenuhan (maks {{ number_format($ringkas['batas_maks_sks'], 0, ',', '.') }} SKS)</p>
                        <p class="mt-1 text-xl font-bold text-emerald-800 sm:text-2xl">{{ number_format($lkdTerpenuhi, 2, ',', '.') }} SKS</p>
                        <p class="mt-0.5 text-xs text-emerald-700">
                            @if ($lkdKinerjaLebih > 0)
                                (kinerja lebih {{ number_format($lkdKinerjaLebih, 2, ',', '.') }} SKS)
                            @else
                                Total SKS memenuhi: {{ number_format($lkdMemenuhi, 2, ',', '.') }} SKS
                            @endif
                        </p>
                    </div>
                    <div class="dashboard-stat rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">SKS Memenuhi</p>
                        <p class="mt-1 text-xl font-bold text-slate-900 sm:text-2xl">{{ number_format($lkdMemenuhi, 2, ',', '.') }}</p>
                        <p class="mt-0.5 text-xs text-slate-500">{{ $ringkas['lkd_jumlah_memenuhi'] }} kegiatan</p>
                    </div>
                    <div class="dashboard-stat rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">SKS Tidak Memenuhi</p>
                        <p class="mt-1 text-xl font-bold text-slate-900 sm:text-2xl">{{ number_format($ringkas['lkd_sks_tidak_memenuhi'], 2, ',', '.') }}</p>
                        <p class="mt-0.5 text-xs text-slate-500">{{ $ringkas['lkd_jumlah_tidak_memenuhi'] }} kegiatan</p>
                    </div>
                    <div class="dashboard-stat rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Belum Diverifikasi</p>
                        <p class="mt-1 text-xl font-bold text-slate-900 sm:text-2xl">{{ number_format($ringkas['lkd_sks_belum'], 2, ',', '.') }}</p>
                        <p class="mt-0.5 text-xs text-slate-500">{{ $ringkas['lkd_jumlah_belum'] }} kegiatan</p>
                    </div>
                </div>

                @foreach ($daftarJenisLkd as $jenis => $label)
                    @php
                        $items = $data['lkd_per_jenis'][$jenis] ?? collect();
                        $totalJenis = (float) $items->sum('jumlah_sks');
                    @endphp
                    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 bg-slate-50 px-5 py-3">
                            <h4 class="text-sm font-semibold text-slate-900">{{ $label }}</h4>
                            <span class="text-xs text-slate-500">{{ $items->count() }} kegiatan &middot; {{ number_format($totalJenis, 2, ',', '.') }} SKS</span>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-[900px] text-left text-sm">
                                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                                    <tr>
                                        <th class="px-4 py-3">Judul</th>
                                        <th class="px-4 py-3">Peran</th>
                                        <th class="px-4 py-3 text-right">SKS</th>
                                        <th class="px-4 py-3">Status Verifikasi</th>
                                        <th class="px-4 py-3">Catatan Asesor</th>
                                        <th class="px-4 py-3">Tanggal Verifikasi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @forelse ($items as $kegiatan)
                                        <tr class="hover:bg-slate-50">
                                            <td class="px-4 py-3 font-medium text-slate-900">{{ $kegiatan->judul }}</td>
                                            <td class="px-4 py-3 text-slate-700">{{ $kegiatan->peran }}</td>
                                            <td class="px-4 py-3 text-right text-slate-800">{{ number_format((float) $kegiatan->jumlah_sks, 2, ',', '.') }}</td>
                                            <td class="px-4 py-3">
                                                <span @class([
                                                    'rounded-full px-2 py-0.5 text-xs font-semibold',
                                                    'bg-slate-100 text-slate-700' => $kegiatan->status_verifikasi === 'belum',
                                                    'bg-emerald-100 text-emerald-800' => $kegiatan->status_verifikasi === 'memenuhi',
                                                    'bg-rose-100 text-rose-800' => $kegiatan->status_verifikasi === 'tidak_memenuhi',
                                                ])>{{ $kegiatan->label_status }}</span>
                                            </td>
                                            <td class="px-4 py-3 text-xs text-slate-600">{{ $kegiatan->catatan_asesor ?: '-' }}</td>
                                            <td class="px-4 py-3 text-xs text-slate-600">
                                                {{ $kegiatan->diverifikasi_pada?->format('d/m/Y') ?? '-' }}
                                                @if ($kegiatan->verifikator)
                                                    <span class="block text-slate-500">{{ $kegiatan->verifikator->name }}</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="6" class="px-5 py-6 text-center text-slate-500">Belum ada kegiatan LKD {{ strtolower($label) }}.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
@endsection
