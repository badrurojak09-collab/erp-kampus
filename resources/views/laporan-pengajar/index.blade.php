@extends('layouts.app')

@section('judul', 'Laporan Pengajaran Dosen')

@section('konten')
    <div class="space-y-4">
        {{-- Kepala Halaman, Filter & Tombol Unduh --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <div class="mb-3 flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">
                        @if ($bagian === 'pengajaran')
                            Laporan Pengajaran Dosen per Semester
                        @else
                            Laporan {{ $daftarBagian[$bagian] }} Dosen per Semester
                        @endif
                    </h2>
                    <p class="mt-0.5 text-xs text-slate-600 sm:text-sm">
                        @if ($bagian === 'pengajaran')
                            Beban mengajar, jumlah mahasiswa KRS disetujui, dan rekap kehadiran kelas per dosen.
                        @elseif ($bagian === 'bimbingan')
                            Jumlah mahasiswa bimbingan aktif dan selesai, sesi bimbingan disetujui, dan daftar bimbingan per dosen.
                        @elseif ($bagian === 'penguji')
                            Jumlah sidang yang diuji dan daftar mahasiswa yang diuji per dosen dengan peran penguji, tanggal sidang, dan nilai.
                        @else
                            Jabatan akademik, jabatan struktural aktif, riwayat jabatan, dan unit kerja dosen.
                        @endif
                    </p>
                    <p class="mt-1 text-xs text-slate-500">{{ $keteranganFilter }}</p>
                </div>

                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('laporan-pengajar.ekspor.xlsx', $queryEkspor) }}"
                       class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-300 bg-emerald-50 px-3.5 py-2 text-xs font-semibold text-emerald-800 hover:bg-emerald-100 sm:text-sm">
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 3v12m0 0-4-4m4 4 4-4" />
                            <path d="M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2" />
                        </svg>
                        Unduh Excel
                    </a>
                    <a href="{{ route('laporan-pengajar.ekspor.csv', $queryEkspor) }}"
                       class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100 sm:text-sm">
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z" />
                            <path d="M14 2v6h6M8 13h8M8 17h5" />
                        </svg>
                        Unduh CSV
                    </a>
                    <a href="{{ route('laporan-pengajar.pdf', $queryEkspor) }}"
                       class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-indigo-700 sm:text-sm">
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M6 9V2h12v7" />
                            <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2" />
                            <path d="M6 14h12v8H6z" />
                        </svg>
                        Unduh PDF
                    </a>
                </div>
            </div>

            <form method="GET" action="{{ route('laporan-pengajar.index') }}" class="flex flex-wrap items-end gap-2">
                <input type="hidden" name="bagian" value="{{ $bagian }}">
                <div class="w-full sm:w-auto">
                    <label for="tahun_akademik_id" class="mb-1 block text-xs font-medium text-slate-600">Tahun Akademik</label>
                    <select id="tahun_akademik_id" name="tahun_akademik_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm sm:w-48">
                        <option value="" @selected($filter['tahun_akademik_id'] === null)>Semua Tahun Akademik</option>
                        @foreach ($tahunAkademik as $item)
                            <option value="{{ $item->id }}" @selected($filter['tahun_akademik_id'] === $item->id)>
                                {{ $item->label }}{{ $item->is_aktif ? ' (Aktif)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                @if ($bolehPilihProdi)
                    <div class="w-full sm:w-auto">
                        <label for="prodi_id" class="mb-1 block text-xs font-medium text-slate-600">Program Studi</label>
                        <select id="prodi_id" name="prodi_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm sm:w-48">
                            <option value="">Semua Prodi</option>
                            @foreach ($prodi as $item)
                                <option value="{{ $item->id }}" @selected($filter['prodi_id'] === $item->id)>{{ $item->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div class="w-full sm:w-auto">
                    <label for="dosen_id" class="mb-1 block text-xs font-medium text-slate-600">Dosen</label>
                    <select id="dosen_id" name="dosen_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm sm:w-48">
                        <option value="">Semua Dosen</option>
                        @foreach ($daftarDosen as $item)
                            <option value="{{ $item->id }}" @selected($filter['dosen_id'] === $item->id)>
                                {{ $item->nama }} ({{ $item->nidn }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="w-full sm:w-auto">
                    <label for="cari" class="mb-1 block text-xs font-medium text-slate-600">Cari Nama / NIDN</label>
                    <input id="cari" name="cari" type="text" value="{{ $filter['cari'] }}" placeholder="Nama atau NIDN dosen..."
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm sm:w-48">
                </div>

                <div class="flex gap-2">
                    <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">
                        Tampilkan
                    </button>
                    <a href="{{ route('laporan-pengajar.index') }}"
                       class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        @include('laporan-pengajar._tabs', [
            'bagian' => $bagian,
            'daftarBagian' => $daftarBagian,
            'routeTab' => 'laporan-pengajar.index',
            'queryEkspor' => $queryEkspor,
        ])

        @include('master.partials.kesalahan-validasi')

        @if ($bagian === 'pengajaran')
        {{-- Kartu Ringkasan Keseluruhan --}}
        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <div class="dashboard-stat rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Total Dosen / Kelas</p>
                <p class="mt-1 text-xl font-bold text-indigo-700 sm:text-2xl">{{ number_format($ringkasan['total_dosen'], 0, ',', '.') }}</p>
                <p class="mt-0.5 text-xs text-slate-500">{{ number_format($ringkasan['total_kelas'], 0, ',', '.') }} kelas diampu</p>
            </div>
            <div class="dashboard-stat rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Total SKS</p>
                <p class="mt-1 text-xl font-bold text-slate-900 sm:text-2xl">{{ number_format($ringkasan['total_sks'], 0, ',', '.') }}</p>
                <p class="mt-0.5 text-xs text-slate-500">Akumulasi SKS seluruh kelas</p>
            </div>
            <div class="dashboard-stat rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Total Mahasiswa</p>
                <p class="mt-1 text-xl font-bold text-emerald-700 sm:text-2xl">{{ number_format($ringkasan['total_mahasiswa'], 0, ',', '.') }}</p>
                <p class="mt-0.5 text-xs text-slate-500">Peserta KRS disetujui lintas kelas</p>
            </div>
            <div class="dashboard-stat rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Rata-rata Kehadiran</p>
                <p class="mt-1 text-xl font-bold text-indigo-700 sm:text-2xl">
                    {{ $ringkasan['rata_rata_kehadiran'] !== null ? number_format($ringkasan['rata_rata_kehadiran'], 2, ',', '.').'%' : '-' }}
                </p>
                <p class="mt-0.5 text-xs text-slate-500">Rata-rata per kelas yang berabsensi</p>
            </div>
        </div>

        {{-- Daftar Laporan per Dosen --}}
        @forelse ($grupDosen as $grup)
            @php
                $dosen = $grup['dosen'];
                $ringkasDosen = $grup['ringkasan'];
            @endphp
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 bg-slate-50 px-5 py-3">
                    <div>
                        <h3 class="text-sm font-semibold text-slate-900">{{ $dosen->nama }}</h3>
                        <p class="mt-0.5 text-xs text-slate-600">
                            NIDN: <span class="font-mono">{{ $dosen->nidn }}</span>
                            &middot; {{ $dosen->prodi?->nama ?? '-' }}
                            &middot; {{ $dosen->jabatan_akademik }} ({{ $dosen->pendidikan_terakhir }})
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-2 text-xs">
                        <span class="rounded-full bg-indigo-100 px-2.5 py-1 font-semibold text-indigo-800">
                            {{ number_format($ringkasDosen['total_kelas'], 0, ',', '.') }} kelas
                        </span>
                        <span class="rounded-full bg-slate-100 border border-slate-200 px-2.5 py-1 font-semibold text-slate-800">
                            {{ number_format($ringkasDosen['total_sks'], 0, ',', '.') }} SKS
                        </span>
                        <span class="rounded-full bg-emerald-100 px-2.5 py-1 font-semibold text-emerald-800">
                            {{ number_format($ringkasDosen['total_mahasiswa'], 0, ',', '.') }} mhs
                        </span>
                        <span class="rounded-full bg-amber-100 px-2.5 py-1 font-semibold text-amber-800">
                            Kehadiran: {{ $ringkasDosen['rata_rata_kehadiran'] !== null ? number_format($ringkasDosen['rata_rata_kehadiran'], 2, ',', '.').'%' : '-' }}
                        </span>
                    </div>
                </div>

                <p class="tabel-petunjuk">Geser tabel ke samping untuk melihat seluruh kolom.</p>

                <div class="overflow-x-auto">
                    <table class="w-full min-w-[820px] text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-4 py-3">Kode Kelas</th>
                                <th class="px-4 py-3">Mata Kuliah</th>
                                <th class="px-4 py-3 text-center">SKS</th>
                                <th class="px-4 py-3">Prodi</th>
                                <th class="px-4 py-3">Hari / Jam</th>
                                <th class="px-4 py-3 text-right">Mahasiswa</th>
                                <th class="px-4 py-3 text-right">Pertemuan</th>
                                <th class="px-4 py-3 text-right">Kehadiran</th>
                                <th class="px-4 py-3">Status Nilai</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($grup['baris'] as $baris)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-4 py-3 text-slate-800">
                                        <span class="font-mono text-xs font-semibold">{{ $baris['kode_kelas'] }}</span>
                                        @if ($filter['tahun_akademik_id'] === null)
                                            <span class="block text-[11px] font-normal text-slate-500">{{ $baris['tahun_akademik'] }}</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="font-medium text-slate-900">{{ $baris['mata_kuliah_nama'] }}</span>
                                        <span class="block font-mono text-[11px] text-slate-500">{{ $baris['mata_kuliah_kode'] }}</span>
                                    </td>
                                    <td class="px-4 py-3 text-center font-medium text-slate-800">{{ $baris['sks'] }}</td>
                                    <td class="px-4 py-3 text-slate-600">{{ $baris['prodi'] }}</td>
                                    <td class="px-4 py-3 text-slate-700">
                                        {{ $baris['hari_jam'] }}
                                        @if (! empty($baris['ruang']))
                                            <span class="block text-[11px] text-slate-500">{{ $baris['ruang'] }}</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right font-medium text-slate-800">{{ number_format($baris['jumlah_mahasiswa'], 0, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-right text-slate-700">{{ number_format($baris['jumlah_pertemuan'], 0, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-right">
                                        @if ($baris['persentase_kehadiran'] !== null)
                                            <span @class([
                                                'rounded-full px-2 py-0.5 text-xs font-semibold',
                                                'bg-emerald-100 text-emerald-800' => $baris['persentase_kehadiran'] >= 75,
                                                'bg-amber-100 text-amber-800' => $baris['persentase_kehadiran'] >= 50 && $baris['persentase_kehadiran'] < 75,
                                                'bg-rose-100 text-rose-800' => $baris['persentase_kehadiran'] < 50,
                                            ])>{{ number_format($baris['persentase_kehadiran'], 2, ',', '.') }}%</span>
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-xs text-slate-600">{{ $baris['status_nilai'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @empty
            <div class="rounded-2xl border border-slate-200 bg-white px-5 py-12 text-center shadow-sm">
                <p class="text-sm font-medium text-slate-700">Belum ada data pengajaran sesuai filter yang dipilih.</p>
                <p class="mt-1 text-xs text-slate-500">Coba ubah tahun akademik, program studi, atau kata kunci pencarian.</p>
            </div>
        @endforelse
        @else
            @include('laporan-pengajar.bagian-'.$bagian, [
                'grupDosen' => $grupDosen,
                'filter' => $filter,
                'modeSaya' => false,
            ])
        @endif
    </div>
@endsection
