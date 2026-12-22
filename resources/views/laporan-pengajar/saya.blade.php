@extends('layouts.app')

@section('judul', 'Laporan Pengajaran Saya')

@section('konten')
    <div class="space-y-4">
        {{-- Kepala Halaman, Filter & Tombol Unduh --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <div class="mb-3 flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">
                        @if ($bagian === 'pengajaran')
                            Laporan Pengajaran Saya
                        @else
                            Laporan {{ $daftarBagian[$bagian] }} Saya
                        @endif
                    </h2>
                    @if ($dosen !== null)
                        <p class="mt-0.5 text-xs text-slate-600 sm:text-sm">
                            {{ $dosen->nama }} &middot; NIDN <span class="font-mono">{{ $dosen->nidn }}</span>
                            &middot; {{ $dosen->prodi?->nama ?? '-' }}
                            &middot; {{ $dosen->jabatan_akademik }} ({{ $dosen->pendidikan_terakhir }})
                        </p>
                    @endif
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

            <form method="GET" action="{{ route('laporan-pengajar.saya') }}" class="flex flex-wrap items-end gap-2">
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

                <div class="flex gap-2">
                    <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">
                        Tampilkan
                    </button>
                    <a href="{{ route('laporan-pengajar.saya') }}"
                       class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        @include('laporan-pengajar._tabs', [
            'bagian' => $bagian,
            'daftarBagian' => $daftarBagian,
            'routeTab' => 'laporan-pengajar.saya',
            'queryEkspor' => $queryEkspor,
        ])

        @if ($dosen === null)
            <div class="rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm text-amber-800">
                Akun ini belum terhubung ke data dosen. Silakan hubungi admin akademik.
            </div>
        @endif

        @if ($bagian === 'pengajaran')
        {{-- Ringkasan Beban Mengajar Saya --}}
        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <div class="dashboard-stat rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Total Kelas</p>
                <p class="mt-1 text-xl font-bold text-indigo-700 sm:text-2xl">{{ number_format($ringkasan['total_kelas'], 0, ',', '.') }}</p>
                <p class="mt-0.5 text-xs text-slate-500">Kelas pada periode terpilih</p>
            </div>
            <div class="dashboard-stat rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Total SKS</p>
                <p class="mt-1 text-xl font-bold text-slate-900 sm:text-2xl">{{ number_format($ringkasan['total_sks'], 0, ',', '.') }}</p>
                <p class="mt-0.5 text-xs text-slate-500">Beban SKS mengajar</p>
            </div>
            <div class="dashboard-stat rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Total Mahasiswa</p>
                <p class="mt-1 text-xl font-bold text-emerald-700 sm:text-2xl">{{ number_format($ringkasan['total_mahasiswa'], 0, ',', '.') }}</p>
                <p class="mt-0.5 text-xs text-slate-500">Peserta KRS disetujui</p>
            </div>
            <div class="dashboard-stat rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Rata-rata Kehadiran</p>
                <p class="mt-1 text-xl font-bold text-indigo-700 sm:text-2xl">
                    {{ $ringkasan['rata_rata_kehadiran'] !== null ? number_format($ringkasan['rata_rata_kehadiran'], 2, ',', '.').'%' : '-' }}
                </p>
                <p class="mt-0.5 text-xs text-slate-500">Rata-rata kelas yang berabsensi</p>
            </div>
        </div>

        {{-- Tabel Kelas yang Diampu --}}
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 bg-slate-50 px-5 py-3">
                <h3 class="text-sm font-semibold text-slate-900">Daftar Kelas yang Diampu</h3>
                <span class="text-xs text-slate-500">{{ number_format($baris->count(), 0, ',', '.') }} kelas</span>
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
                        @forelse ($baris as $item)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3 text-slate-800">
                                    <span class="font-mono text-xs font-semibold">{{ $item['kode_kelas'] }}</span>
                                    @if ($filter['tahun_akademik_id'] === null)
                                        <span class="block text-[11px] font-normal text-slate-500">{{ $item['tahun_akademik'] }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <span class="font-medium text-slate-900">{{ $item['mata_kuliah_nama'] }}</span>
                                    <span class="block font-mono text-[11px] text-slate-500">{{ $item['mata_kuliah_kode'] }}</span>
                                </td>
                                <td class="px-4 py-3 text-center font-medium text-slate-800">{{ $item['sks'] }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $item['prodi'] }}</td>
                                <td class="px-4 py-3 text-slate-700">
                                    {{ $item['hari_jam'] }}
                                    @if (! empty($item['ruang']))
                                        <span class="block text-[11px] text-slate-500">{{ $item['ruang'] }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right font-medium text-slate-800">{{ number_format($item['jumlah_mahasiswa'], 0, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right text-slate-700">{{ number_format($item['jumlah_pertemuan'], 0, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right">
                                    @if ($item['persentase_kehadiran'] !== null)
                                        <span @class([
                                            'rounded-full px-2 py-0.5 text-xs font-semibold',
                                            'bg-emerald-100 text-emerald-800' => $item['persentase_kehadiran'] >= 75,
                                            'bg-amber-100 text-amber-800' => $item['persentase_kehadiran'] >= 50 && $item['persentase_kehadiran'] < 75,
                                            'bg-rose-100 text-rose-800' => $item['persentase_kehadiran'] < 50,
                                        ])>{{ number_format($item['persentase_kehadiran'], 2, ',', '.') }}%</span>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-600">{{ $item['status_nilai'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-5 py-10 text-center text-slate-500">Belum ada kelas yang diampu pada tahun akademik ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @else
            @php
                $grupDosen = $dosen !== null
                    ? collect([['dosen' => $dosen, 'baris' => $baris, 'ringkasan' => $ringkasan]])
                    : collect();
            @endphp
            @include('laporan-pengajar.bagian-'.$bagian, [
                'grupDosen' => $grupDosen,
                'filter' => $filter,
                'modeSaya' => true,
            ])
        @endif
    </div>
@endsection
