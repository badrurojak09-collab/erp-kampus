@extends('layouts.app')

@section('judul', 'Rekap BKD')

@section('konten')
    <div class="space-y-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <div class="mb-3 flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Rekap Beban Kerja Dosen (BKD)</h2>
                    <p class="mt-0.5 text-xs text-slate-600 sm:text-sm">Total SKS pengajaran, bimbingan, penguji, tugas tambahan, kegiatan BKD, dan realisasi LKD seluruh dosen per semester.</p>
                    <p class="mt-1 text-xs text-slate-500">{{ $keteranganFilter }}</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('bkd.rekap.xlsx', $filter) }}"
                       class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-300 bg-emerald-50 px-3.5 py-2 text-xs font-semibold text-emerald-800 hover:bg-emerald-100 sm:text-sm">
                        Ekspor Excel
                    </a>
                    <a href="{{ route('bkd.rekap.csv', $filter) }}"
                       class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100 sm:text-sm">
                        Ekspor CSV
                    </a>
                    <a href="{{ route('bkd.rekap.pdf', $filter) }}"
                       class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-700 px-3.5 py-2 text-xs font-semibold text-white hover:bg-emerald-800 sm:text-sm">
                        Unduh PDF
                    </a>
                </div>
            </div>

            <form method="GET" action="{{ route('bkd.rekap') }}" class="flex flex-wrap items-end gap-2">
                @if ($bolehPilihProdi)
                    <div class="w-full sm:w-auto">
                        <label for="prodi_id" class="mb-1 block text-xs font-medium text-slate-600">Program Studi</label>
                        <select id="prodi_id" name="prodi_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm sm:w-60">
                            <option value="">Semua Prodi</option>
                            @foreach ($prodi as $item)
                                <option value="{{ $item->id }}" @selected($filter['prodi_id'] === $item->id)>{{ $item->nama }}</option>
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
                    <a href="{{ route('bkd.rekap') }}" class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Reset</a>
                </div>
            </form>
        </div>

        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <div class="dashboard-stat rounded-2xl border border-emerald-200 bg-emerald-50 p-4 shadow-sm">
                <p class="text-xs font-medium uppercase tracking-wide text-emerald-800">Total SKS</p>
                <p class="mt-1 text-xl font-bold text-emerald-800 sm:text-2xl">{{ number_format($hasil['ringkasan']['total_sks'], 2, ',', '.') }}</p>
                <p class="mt-0.5 text-xs text-emerald-700">{{ number_format($hasil['ringkasan']['total_dosen'], 0, ',', '.') }} dosen</p>
            </div>
            <div class="dashboard-stat rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">SKS Pengajaran</p>
                <p class="mt-1 text-xl font-bold text-slate-900 sm:text-2xl">{{ number_format($hasil['ringkasan']['sks_pengajaran'], 2, ',', '.') }}</p>
            </div>
            <div class="dashboard-stat rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">SKS Bimbingan</p>
                <p class="mt-1 text-xl font-bold text-slate-900 sm:text-2xl">{{ number_format($hasil['ringkasan']['sks_bimbingan'], 2, ',', '.') }}</p>
            </div>
            <div class="dashboard-stat rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">SKS Penguji</p>
                <p class="mt-1 text-xl font-bold text-slate-900 sm:text-2xl">{{ number_format($hasil['ringkasan']['sks_penguji'], 2, ',', '.') }}</p>
            </div>
            <div class="dashboard-stat rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">SKS Tugas Tambahan</p>
                <p class="mt-1 text-xl font-bold text-slate-900 sm:text-2xl">{{ number_format($hasil['ringkasan']['sks_tugas'], 2, ',', '.') }}</p>
            </div>
            <div class="dashboard-stat rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">SKS Penelitian</p>
                <p class="mt-1 text-xl font-bold text-slate-900 sm:text-2xl">{{ number_format($hasil['ringkasan']['sks_penelitian'], 2, ',', '.') }}</p>
            </div>
            <div class="dashboard-stat rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">SKS Pengabdian</p>
                <p class="mt-1 text-xl font-bold text-slate-900 sm:text-2xl">{{ number_format($hasil['ringkasan']['sks_pengabdian'], 2, ',', '.') }}</p>
            </div>
            <div class="dashboard-stat rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">SKS Penunjang</p>
                <p class="mt-1 text-xl font-bold text-slate-900 sm:text-2xl">{{ number_format($hasil['ringkasan']['sks_penunjang'], 2, ',', '.') }}</p>
            </div>
            <div class="dashboard-stat rounded-2xl border border-emerald-200 bg-emerald-50 p-4 shadow-sm">
                <p class="text-xs font-medium uppercase tracking-wide text-emerald-800">LKD SKS Memenuhi</p>
                <p class="mt-1 text-xl font-bold text-emerald-800 sm:text-2xl">{{ number_format($hasil['ringkasan']['lkd_sks_memenuhi'], 2, ',', '.') }}</p>
            </div>
            <div class="dashboard-stat rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">LKD SKS Terpenuhi (maks 16)</p>
                <p class="mt-1 text-xl font-bold text-slate-900 sm:text-2xl">{{ number_format($hasil['ringkasan']['lkd_sks_terpenuhi'], 2, ',', '.') }}</p>
            </div>
            <div class="dashboard-stat rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">LKD Kinerja Lebih</p>
                <p class="mt-1 text-xl font-bold text-slate-900 sm:text-2xl">{{ number_format($hasil['ringkasan']['lkd_sks_kinerja_lebih'], 2, ',', '.') }}</p>
            </div>
            <div class="dashboard-stat rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">LKD Belum Diverifikasi</p>
                <p class="mt-1 text-xl font-bold text-slate-900 sm:text-2xl">{{ number_format($hasil['ringkasan']['lkd_jumlah_belum'], 0, ',', '.') }}</p>
                <p class="mt-0.5 text-xs text-slate-500">kegiatan</p>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white px-4 py-3 text-xs text-slate-600 shadow-sm">
            Info status beban per dosen: <strong>Kurang</strong> (&lt; 12 SKS), <strong>Memenuhi</strong> (12–16 SKS), <strong>Lebih</strong> (&gt; 16 SKS) per semester. Status hanya informasi dan tidak memblokir.
            <br>Kolom LKD: SKS memenuhi adalah total SKS LKD berstatus memenuhi; SKS terpenuhi dibatasi maksimal 16 SKS; selisih di atas 16 SKS dihitung kinerja lebih; belum diverifikasi adalah jumlah kegiatan LKD yang belum dinilai asesor.
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 bg-slate-50 px-5 py-3">
                <h3 class="text-sm font-semibold text-slate-900">Daftar Dosen dan Total SKS</h3>
                <span class="text-xs text-slate-500">{{ number_format($hasil['baris']->count(), 0, ',', '.') }} dosen</span>
            </div>

            <p class="tabel-petunjuk">Geser tabel ke samping untuk melihat seluruh kolom.</p>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[1600px] text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-3">NIDN</th>
                            <th class="px-4 py-3">Nama Dosen</th>
                            <th class="px-4 py-3">Program Studi</th>
                            <th class="px-4 py-3">Jabatan Akademik</th>
                            <th class="px-4 py-3 text-right">Pengajaran</th>
                            <th class="px-4 py-3 text-right">Bimbingan</th>
                            <th class="px-4 py-3 text-right">Penguji</th>
                            <th class="px-4 py-3 text-right">Tugas Tambahan</th>
                            <th class="px-4 py-3 text-right">Penelitian</th>
                            <th class="px-4 py-3 text-right">Pengabdian</th>
                            <th class="px-4 py-3 text-right">Penunjang</th>
                            <th class="px-4 py-3 text-right">Total SKS</th>
                            <th class="px-4 py-3">Status Beban</th>
                            <th class="px-4 py-3 text-right">LKD SKS Memenuhi</th>
                            <th class="px-4 py-3 text-right">LKD SKS Terpenuhi (maks 16)</th>
                            <th class="px-4 py-3 text-right">LKD Kinerja Lebih</th>
                            <th class="px-4 py-3 text-right">LKD Belum Diverifikasi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($hasil['baris'] as $item)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3 font-mono text-xs text-slate-700">{{ $item['nidn'] }}</td>
                                <td class="px-4 py-3 font-medium text-slate-900">{{ $item['nama'] }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $item['prodi'] }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $item['jabatan_akademik'] }}</td>
                                <td class="px-4 py-3 text-right text-slate-700">{{ number_format($item['sks_pengajaran'], 2, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right text-slate-700">{{ number_format($item['sks_bimbingan'], 2, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right text-slate-700">{{ number_format($item['sks_penguji'], 2, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right text-slate-700">{{ number_format($item['sks_tugas'], 2, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right text-slate-700">{{ number_format($item['sks_penelitian'], 2, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right text-slate-700">{{ number_format($item['sks_pengabdian'], 2, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right text-slate-700">{{ number_format($item['sks_penunjang'], 2, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right font-semibold text-emerald-800">{{ number_format($item['total_sks'], 2, ',', '.') }}</td>
                                <td class="px-4 py-3 text-xs font-semibold text-slate-700">{{ $item['status_beban_label'] }}</td>
                                <td class="px-4 py-3 text-right text-slate-700">{{ number_format($item['lkd_sks_memenuhi'], 2, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right text-slate-700">{{ number_format($item['lkd_sks_terpenuhi'], 2, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right text-slate-700">{{ number_format($item['lkd_sks_kinerja_lebih'], 2, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right text-slate-700">{{ $item['lkd_jumlah_belum'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="17" class="px-5 py-10 text-center text-slate-500">Belum ada data dosen atau kegiatan BKD sesuai filter.</td></tr>
                        @endforelse
                    </tbody>
                    @if ($hasil['baris']->isNotEmpty())
                        <tfoot class="bg-slate-50 font-semibold">
                            <tr>
                                <td colspan="4" class="px-4 py-3 text-slate-800">TOTAL ({{ number_format($hasil['ringkasan']['total_dosen'], 0, ',', '.') }} dosen)</td>
                                <td class="px-4 py-3 text-right">{{ number_format($hasil['ringkasan']['sks_pengajaran'], 2, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right">{{ number_format($hasil['ringkasan']['sks_bimbingan'], 2, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right">{{ number_format($hasil['ringkasan']['sks_penguji'], 2, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right">{{ number_format($hasil['ringkasan']['sks_tugas'], 2, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right">{{ number_format($hasil['ringkasan']['sks_penelitian'], 2, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right">{{ number_format($hasil['ringkasan']['sks_pengabdian'], 2, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right">{{ number_format($hasil['ringkasan']['sks_penunjang'], 2, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right text-emerald-800">{{ number_format($hasil['ringkasan']['total_sks'], 2, ',', '.') }}</td>
                                <td class="px-4 py-3"></td>
                                <td class="px-4 py-3 text-right">{{ number_format($hasil['ringkasan']['lkd_sks_memenuhi'], 2, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right">{{ number_format($hasil['ringkasan']['lkd_sks_terpenuhi'], 2, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right">{{ number_format($hasil['ringkasan']['lkd_sks_kinerja_lebih'], 2, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right">{{ $hasil['ringkasan']['lkd_jumlah_belum'] }}</td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>
    </div>
@endsection
