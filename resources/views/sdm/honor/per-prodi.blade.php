@extends('layouts.app')

@section('judul', 'Rekap Honor per Prodi')

@section('konten')
    <div class="space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <form method="GET" action="{{ route('sdm.honor.per-prodi') }}" class="flex flex-wrap items-end gap-2">
                <div>
                    <label for="tahun_akademik_id" class="mb-1 block text-xs font-medium text-slate-500">Tahun Akademik</label>
                    <select id="tahun_akademik_id" name="tahun_akademik_id" class="w-56 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        @foreach ($daftarTahun as $tahun)
                            <option value="{{ $tahun->id }}" @selected($tahunAkademik?->id === $tahun->id)>{{ $tahun->label }}</option>
                        @endforeach
                    </select>
                </div>
                @if (auth()->user()->isAdminSdm())
                    <div>
                        <label for="prodi_id" class="mb-1 block text-xs font-medium text-slate-500">Prodi</label>
                        <select id="prodi_id" name="prodi_id" class="w-44 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            <option value="">Semua</option>
                            @foreach ($prodi as $item)
                                <option value="{{ $item->id }}" @selected($prodiId === $item->id)>{{ $item->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Tampilkan</button>
            </form>

            <div class="flex flex-wrap gap-2">
                <a href="{{ route('sdm.honor.per-prodi.csv', request()->query()) }}" class="rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-2 text-sm font-medium text-emerald-700 hover:bg-emerald-100">Ekspor CSV</a>
                <a href="{{ route('sdm.honor.per-prodi.xlsx', request()->query()) }}" class="rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-2 text-sm font-medium text-emerald-700 hover:bg-emerald-100">Ekspor XLSX</a>
                <a href="{{ route('sdm.honor.index', request()->query()) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Rekap per Dosen</a>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-4 text-sm text-slate-600 shadow-sm">
            @if ($tahunAkademik)
                Tahun akademik <strong>{{ $tahunAkademik->label }}</strong>. Honor dihitung memakai {{ $jumlahBulan }} bulan dalam rentang semester.
            @else
                Tahun akademik belum dipilih.
            @endif
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Program Studi</th>
                            <th class="px-5 py-3 text-right">Dosen</th>
                            <th class="px-5 py-3 text-right">Kelas</th>
                            <th class="px-5 py-3 text-right">SKS</th>
                            <th class="px-5 py-3 text-right">Jam / Minggu</th>
                            <th class="px-5 py-3 text-right">Jam / Semester</th>
                            <th class="px-5 py-3 text-right">Honor / Semester</th>
                            <th class="px-5 py-3 text-right">Honor / Bulan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($rekapProdi as $baris)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3 font-medium text-slate-800">
                                    {{ $baris['nama_prodi'] }}
                                    @if ($baris['prodi'] && auth()->user()->isAdminSdm())
                                        <a href="{{ route('sdm.honor.index', array_merge(request()->query(), ['prodi_id' => $baris['prodi']->id])) }}" class="ml-1 text-xs text-indigo-600 hover:underline">rincian</a>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-right text-slate-600">{{ $baris['jumlah_dosen'] }}</td>
                                <td class="px-5 py-3 text-right text-slate-600">{{ $baris['jumlah_kelas'] }}</td>
                                <td class="px-5 py-3 text-right text-slate-600">{{ $baris['total_sks'] }}</td>
                                <td class="px-5 py-3 text-right text-slate-600">{{ number_format($baris['jam_minggu'], 2, ',', '.') }}</td>
                                <td class="px-5 py-3 text-right text-slate-600">{{ number_format($baris['jam_semester'], 2, ',', '.') }}</td>
                                <td class="px-5 py-3 text-right text-slate-700">Rp {{ number_format($baris['honor_semester'], 0, ',', '.') }}</td>
                                <td class="px-5 py-3 text-right font-medium text-slate-900">Rp {{ number_format($baris['honor_bulanan'], 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-5 py-10 text-center text-slate-500">Belum ada data honor per prodi.</td></tr>
                        @endforelse
                    </tbody>
                    @if ($rekapProdi->isNotEmpty())
                        <tfoot class="bg-slate-50 font-semibold text-slate-800">
                            <tr>
                                <td class="px-5 py-3">Total</td>
                                <td class="px-5 py-3 text-right">{{ $rekapProdi->sum('jumlah_dosen') }}</td>
                                <td class="px-5 py-3 text-right">{{ $rekapProdi->sum('jumlah_kelas') }}</td>
                                <td class="px-5 py-3 text-right">{{ $rekapProdi->sum('total_sks') }}</td>
                                <td class="px-5 py-3 text-right">{{ number_format($rekapProdi->sum('jam_minggu'), 2, ',', '.') }}</td>
                                <td class="px-5 py-3 text-right">{{ number_format($rekapProdi->sum('jam_semester'), 2, ',', '.') }}</td>
                                <td class="px-5 py-3 text-right">Rp {{ number_format($rekapProdi->sum('honor_semester'), 0, ',', '.') }}</td>
                                <td class="px-5 py-3 text-right">Rp {{ number_format($rekapProdi->sum('honor_bulanan'), 0, ',', '.') }}</td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>
    </div>
@endsection
