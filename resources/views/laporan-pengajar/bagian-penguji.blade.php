@php
    $totalSidang = (int) $grupDosen->sum(fn ($grup) => $grup['ringkasan']['total_sidang']);
    $totalDitugaskan = (int) $grupDosen->sum(fn ($grup) => $grup['ringkasan']['total_ditugaskan']);
@endphp

<div class="grid gap-3 sm:grid-cols-3">
    <div class="dashboard-stat rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Dosen Terlibat</p>
        <p class="mt-1 text-xl font-bold text-slate-900 sm:text-2xl">{{ number_format($grupDosen->count(), 0, ',', '.') }}</p>
        <p class="mt-0.5 text-xs text-slate-500">Dosen yang menjadi penguji</p>
    </div>
    <div class="dashboard-stat rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Sidang Diuji</p>
        <p class="mt-1 text-xl font-bold text-emerald-700 sm:text-2xl">{{ number_format($totalSidang, 0, ',', '.') }}</p>
        <p class="mt-0.5 text-xs text-slate-500">Sidang dengan tanggal sidang</p>
    </div>
    <div class="dashboard-stat rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Mahasiswa Ditugaskan</p>
        <p class="mt-1 text-xl font-bold text-slate-900 sm:text-2xl">{{ number_format($totalDitugaskan, 0, ',', '.') }}</p>
        <p class="mt-0.5 text-xs text-slate-500">Penugasan penguji 1, 2, dan 3</p>
    </div>
</div>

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
                    &middot; {{ $dosen->jabatan_akademik ?? '-' }}
                </p>
            </div>
            <div class="flex flex-wrap gap-2 text-xs">
                <span class="rounded-full bg-emerald-100 px-2.5 py-1 font-semibold text-emerald-800">
                    {{ number_format($ringkasDosen['total_sidang'], 0, ',', '.') }} sidang diuji
                </span>
                <span class="rounded-full bg-slate-100 px-2.5 py-1 font-semibold text-slate-800">
                    {{ number_format($ringkasDosen['total_ditugaskan'], 0, ',', '.') }} penugasan
                </span>
            </div>
        </div>

        <p class="tabel-petunjuk">Geser tabel ke samping untuk melihat seluruh kolom.</p>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[900px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Mahasiswa</th>
                        <th class="px-4 py-3">Prodi</th>
                        <th class="px-4 py-3">Judul Skripsi</th>
                        <th class="px-4 py-3">Peran</th>
                        <th class="px-4 py-3">Tanggal Sidang</th>
                        <th class="px-4 py-3 text-right">Nilai Akhir</th>
                        <th class="px-4 py-3">Nilai Huruf</th>
                        <th class="px-4 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($grup['baris'] as $item)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <span class="font-medium text-slate-900">{{ $item['nama'] }}</span>
                                <span class="block font-mono text-[11px] text-slate-500">{{ $item['nim'] }}</span>
                            </td>
                            <td class="px-4 py-3 text-slate-600">{{ $item['prodi'] }}</td>
                            <td class="px-4 py-3 text-slate-800">
                                {{ $item['judul'] }}
                                @if ($filter['tahun_akademik_id'] === null)
                                    <span class="block text-[11px] text-slate-500">{{ $item['tahun_akademik'] }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-600">{{ $item['peran'] }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $item['tanggal_sidang'] ?? '-' }}</td>
                            <td class="px-4 py-3 text-right text-slate-800">
                                {{ $item['nilai_akhir'] !== null ? number_format($item['nilai_akhir'], 2, ',', '.') : '-' }}
                            </td>
                            <td class="px-4 py-3 text-slate-700">{{ $item['nilai_huruf'] }}</td>
                            <td class="px-4 py-3 text-xs text-slate-600">{{ $item['status_label'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@empty
    <div class="rounded-2xl border border-slate-200 bg-white px-5 py-12 text-center shadow-sm">
        <p class="text-sm font-medium text-slate-700">Belum ada data penguji sesuai filter yang dipilih.</p>
        <p class="mt-1 text-xs text-slate-500">Coba ubah tahun akademik, program studi, atau kata kunci pencarian.</p>
    </div>
@endforelse
