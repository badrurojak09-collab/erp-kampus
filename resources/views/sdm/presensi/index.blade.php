@extends('layouts.app')

@section('judul', 'Presensi Pegawai')

@section('konten')
    @php $admin = auth()->user()->isAdminSdm(); @endphp

    <div class="space-y-4">
        <div class="grid gap-3 sm:grid-cols-3">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs uppercase tracking-wide text-slate-500">Hadir</p>
                <p class="mt-1 text-2xl font-semibold text-emerald-700">{{ $ringkasan['hadir'] }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs uppercase tracking-wide text-slate-500">Telat</p>
                <p class="mt-1 text-2xl font-semibold text-amber-700">{{ $ringkasan['telat'] }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs uppercase tracking-wide text-slate-500">Alfa</p>
                <p class="mt-1 text-2xl font-semibold text-rose-700">{{ $ringkasan['alfa'] }}</p>
            </div>
        </div>

        <div class="flex flex-wrap items-end justify-between gap-3">
            <form method="GET" action="{{ route('sdm.presensi.index') }}" class="flex flex-wrap items-end gap-2">
                <div>
                    <label for="bulan" class="mb-1 block text-xs font-medium text-slate-500">Bulan</label>
                    <input id="bulan" name="bulan" type="month" value="{{ $bulan }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                @if ($admin)
                    <div>
                        <label for="unit_kerja_id" class="mb-1 block text-xs font-medium text-slate-500">Unit</label>
                        <select id="unit_kerja_id" name="unit_kerja_id" class="w-44 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            <option value="">Semua</option>
                            @foreach ($unitKerja as $item)
                                <option value="{{ $item->id }}" @selected((int) $filter['unit_kerja_id'] === $item->id)>{{ $item->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="q" class="mb-1 block text-xs font-medium text-slate-500">Cari</label>
                        <input id="q" name="q" type="search" value="{{ $filter['q'] }}" class="w-40 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                @endif
                <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Tampilkan</button>
            </form>

            <div class="flex flex-wrap gap-2">
                <a href="{{ route('sdm.presensi.csv', request()->query()) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Ekspor CSV</a>
                <a href="{{ route('sdm.presensi.xlsx', request()->query()) }}" class="rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-2 text-sm font-medium text-emerald-700 hover:bg-emerald-100">Ekspor XLSX</a>
                @if ($admin)
                    <a href="{{ route('sdm.presensi.harian') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Isi Presensi Harian</a>
                @endif
            </div>
        </div>

        @if (! empty($kalender))
            <div class="rounded-2xl border border-slate-200 bg-white p-4 text-xs text-slate-600 shadow-sm">
                <p class="font-medium text-slate-800">Rentang Kalender Akademik: {{ $kalender['tahun'] }}</p>
                <p class="mt-1">{{ $kalender['mulai']->format('d/m/Y') }} s.d. {{ $kalender['selesai']->format('d/m/Y') }}. Rekap bulanan mengikuti bulan dalam semester ini.</p>
                <div class="mt-2 flex flex-wrap gap-1.5">
                    @foreach ($kalender['bulan'] as $item)
                        <a href="{{ route('sdm.presensi.index', ['bulan' => $item['label']]) }}"
                           class="rounded-md px-2 py-1 {{ $bulan === $item['label'] ? 'bg-indigo-600 text-white' : 'border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                            {{ $item['label'] }}
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        @if (! $dosen)
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-5 py-3">Pegawai</th>
                                <th class="px-5 py-3">Unit</th>
                                <th class="px-5 py-3">Hadir</th>
                                <th class="px-5 py-3">Telat</th>
                                <th class="px-5 py-3">Izin/Sakit/Cuti</th>
                                <th class="px-5 py-3">Dinas Luar</th>
                                <th class="px-5 py-3">Alfa</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($rekap as $baris)
                                <tr>
                                    <td class="px-5 py-3">
                                        <p class="font-medium text-slate-800">{{ $baris['pegawai']->nama }}</p>
                                        <p class="text-xs text-slate-500">{{ $baris['pegawai']->nip }}</p>
                                    </td>
                                    <td class="px-5 py-3 text-slate-600">{{ $baris['pegawai']->unitKerja?->nama ?? '-' }}</td>
                                    <td class="px-5 py-3 text-slate-700">{{ $baris['hadir'] }}</td>
                                    <td class="px-5 py-3 text-amber-700">{{ $baris['telat'] }}</td>
                                    <td class="px-5 py-3 text-slate-600">{{ $baris['izin'] }}</td>
                                    <td class="px-5 py-3 text-slate-600">{{ $baris['dinas_luar'] }}</td>
                                    <td class="px-5 py-3 text-rose-700">{{ $baris['alfa'] }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="px-5 py-10 text-center text-slate-500">Belum ada data presensi pada bulan ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @else
            @foreach ($rekap as $baris)
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h3 class="text-sm font-semibold text-slate-900">{{ $baris['pegawai']->nama }}</h3>
                    <p class="text-xs text-slate-500">Hadir {{ $baris['hadir'] }} &middot; Telat {{ $baris['telat'] }} &middot; Izin/Sakit/Cuti {{ $baris['izin'] }} &middot; Alfa {{ $baris['alfa'] }}</p>

                    <div class="mt-4 overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                                <tr><th class="px-4 py-2">Tanggal</th><th class="px-4 py-2">Masuk</th><th class="px-4 py-2">Pulang</th><th class="px-4 py-2">Status</th></tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse ($baris['pegawai']->presensi as $presensi)
                                    <tr>
                                        <td class="px-4 py-2 text-slate-600">{{ $presensi->tanggal?->format('d/m/Y') }}</td>
                                        <td class="px-4 py-2 text-slate-600">{{ $presensi->jam_masuk_singkat ?? '-' }}</td>
                                        <td class="px-4 py-2 text-slate-600">{{ $presensi->jam_pulang_singkat ?? '-' }}</td>
                                        <td class="px-4 py-2 text-slate-700">{{ $presensi->label_status }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="px-4 py-6 text-center text-slate-500">Belum ada presensi.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endforeach
        @endif
    </div>
@endsection
