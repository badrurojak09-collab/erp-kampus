@extends('layouts.app')

@section('judul', 'Honor Mengajar')

@section('konten')
    @php $admin = auth()->user()->isAdminSdm(); @endphp

    <div class="space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <form method="GET" action="{{ route('sdm.honor.index') }}" class="flex flex-wrap items-end gap-2">
                <div>
                    <label for="tahun_akademik_id" class="mb-1 block text-xs font-medium text-slate-500">Tahun Akademik</label>
                    <select id="tahun_akademik_id" name="tahun_akademik_id" class="w-56 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        @foreach ($daftarTahun as $tahun)
                            <option value="{{ $tahun->id }}" @selected($tahunAkademik?->id === $tahun->id)>{{ $tahun->label }}</option>
                        @endforeach
                    </select>
                </div>
                @if ($admin)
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
                <a href="{{ route('sdm.honor.per-prodi', request()->query()) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Rekap per Prodi</a>
                <a href="{{ route('sdm.honor.bulanan', request()->query()) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Rekap Bulanan</a>
                <a href="{{ route('sdm.honor.csv', request()->query()) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Ekspor CSV</a>
                <a href="{{ route('sdm.honor.xlsx', request()->query()) }}" class="rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-2 text-sm font-medium text-emerald-700 hover:bg-emerald-100">Ekspor XLSX</a>
                <a href="{{ route('sdm.honor.cetak', request()->query()) }}" target="_blank" rel="noopener" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Cetak / PDF</a>
                <a href="{{ route('sdm.honor.pdf', request()->query()) }}" class="rounded-lg border border-indigo-200 bg-indigo-50 px-4 py-2 text-sm font-medium text-indigo-700 hover:bg-indigo-100">Unduh PDF</a>
                @if ($admin)
                    <a href="{{ route('sdm.honor.tarif') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Atur Tarif</a>
                @endif
            </div>
        </div>

        <div class="grid gap-3 sm:grid-cols-3">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs uppercase tracking-wide text-slate-500">Total SKS</p>
                <p class="mt-1 text-2xl font-semibold text-slate-900">{{ $totalSks }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs uppercase tracking-wide text-slate-500">Total Jam / Semester</p>
                <p class="mt-1 text-2xl font-semibold text-slate-900">{{ number_format($totalJam, 2, ',', '.') }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs uppercase tracking-wide text-slate-500">Total Honor / Semester</p>
                <p class="mt-1 text-2xl font-semibold text-emerald-700">Rp {{ number_format($totalHonor, 0, ',', '.') }}</p>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-4 text-sm text-slate-600 shadow-sm">
            Tarif aktif:
            @if ($tarif)
                <strong>Rp {{ number_format((float) $tarif->nominal, 0, ',', '.') }}</strong> {{ $tarif->label_dasar }}.
                Honor per bulan = honor semester dibagi {{ $jumlahBulan ?? config('sdm.bulan_per_semester') }} bulan.
            @else
                belum diatur. Honor dihitung Rp 0.
            @endif
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Dosen</th>
                            <th class="px-5 py-3">Prodi</th>
                            <th class="px-5 py-3">Kelas</th>
                            <th class="px-5 py-3">SKS</th>
                            <th class="px-5 py-3">Jam / Minggu</th>
                            <th class="px-5 py-3">Jam / Semester</th>
                            <th class="px-5 py-3">Honor / Semester</th>
                            <th class="px-5 py-3">Honor / Bulan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($rekap as $baris)
                            <tr>
                                <td class="px-5 py-3 font-medium text-slate-800">{{ $baris['dosen']->nama }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $baris['dosen']->prodi?->nama }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $baris['jumlah_kelas'] }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $baris['total_sks'] }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ number_format($baris['jam_minggu'], 2, ',', '.') }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ number_format($baris['jam_semester'], 2, ',', '.') }}</td>
                                <td class="px-5 py-3 text-slate-700">Rp {{ number_format($baris['honor_semester'], 0, ',', '.') }}</td>
                                <td class="px-5 py-3 font-medium text-slate-900">Rp {{ number_format($baris['honor_bulanan'], 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-5 py-10 text-center text-slate-500">Belum ada data honor.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
