@php
    $totalAktif = (int) $grupDosen->sum(fn ($grup) => $grup['ringkasan']['total_aktif']);
    $totalSelesai = (int) $grupDosen->sum(fn ($grup) => $grup['ringkasan']['total_selesai']);
    $totalSesi = (int) $grupDosen->sum(fn ($grup) => $grup['ringkasan']['sesi_disetujui']);
    $totalBimbingan = (int) $grupDosen->sum(fn ($grup) => $grup['ringkasan']['total_bimbingan']);
@endphp

<div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
    <div class="dashboard-stat rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Bimbingan Aktif</p>
        <p class="mt-1 text-xl font-bold text-emerald-700 sm:text-2xl">{{ number_format($totalAktif, 0, ',', '.') }}</p>
        <p class="mt-0.5 text-xs text-slate-500">Mahasiswa bimbingan berjalan</p>
    </div>
    <div class="dashboard-stat rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Bimbingan Selesai</p>
        <p class="mt-1 text-xl font-bold text-slate-900 sm:text-2xl">{{ number_format($totalSelesai, 0, ',', '.') }}</p>
        <p class="mt-0.5 text-xs text-slate-500">Skripsi berstatus selesai</p>
    </div>
    <div class="dashboard-stat rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Sesi Disetujui</p>
        <p class="mt-1 text-xl font-bold text-emerald-700 sm:text-2xl">{{ number_format($totalSesi, 0, ',', '.') }}</p>
        <p class="mt-0.5 text-xs text-slate-500">Sesi bimbingan yang disetujui</p>
    </div>
    <div class="dashboard-stat rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Total Mahasiswa Bimbingan</p>
        <p class="mt-1 text-xl font-bold text-slate-900 sm:text-2xl">{{ number_format($totalBimbingan, 0, ',', '.') }}</p>
        <p class="mt-0.5 text-xs text-slate-500">Sebagai pembimbing 1 atau 2</p>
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
                    {{ number_format($ringkasDosen['total_aktif'], 0, ',', '.') }} aktif
                </span>
                <span class="rounded-full bg-slate-100 px-2.5 py-1 font-semibold text-slate-800">
                    {{ number_format($ringkasDosen['total_selesai'], 0, ',', '.') }} selesai
                </span>
                <span class="rounded-full bg-amber-100 px-2.5 py-1 font-semibold text-amber-800">
                    {{ number_format($ringkasDosen['sesi_disetujui'], 0, ',', '.') }} sesi disetujui
                </span>
            </div>
        </div>

        <p class="tabel-petunjuk">Geser tabel ke samping untuk melihat seluruh kolom.</p>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[840px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Mahasiswa</th>
                        <th class="px-4 py-3">Prodi</th>
                        <th class="px-4 py-3">Judul Skripsi</th>
                        <th class="px-4 py-3">Peran</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Sesi Disetujui</th>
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
                            <td class="px-4 py-3">
                                <span @class([
                                    'rounded-full px-2 py-0.5 text-xs font-semibold',
                                    'bg-emerald-100 text-emerald-800' => $item['status'] === 'selesai',
                                    'bg-amber-100 text-amber-800' => $item['aktif'] && $item['status'] !== 'selesai',
                                    'bg-rose-100 text-rose-800' => $item['status'] === 'ditolak',
                                ])>{{ $item['status_label'] }}</span>
                            </td>
                            <td class="px-4 py-3 text-right font-medium text-slate-800">{{ $item['sesi_disetujui'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@empty
    <div class="rounded-2xl border border-slate-200 bg-white px-5 py-12 text-center shadow-sm">
        <p class="text-sm font-medium text-slate-700">Belum ada data bimbingan sesuai filter yang dipilih.</p>
        <p class="mt-1 text-xs text-slate-500">Coba ubah tahun akademik, program studi, atau kata kunci pencarian.</p>
    </div>
@endforelse
