@php
    $totalStruktural = (int) $grupDosen->sum(fn ($grup) => $grup['ringkasan']['jumlah_struktural_aktif']);
    $totalRiwayat = (int) $grupDosen->sum(fn ($grup) => $grup['ringkasan']['jumlah_riwayat']);
@endphp

<div class="grid gap-3 sm:grid-cols-3">
    <div class="dashboard-stat rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Dosen</p>
        <p class="mt-1 text-xl font-bold text-slate-900 sm:text-2xl">{{ number_format($grupDosen->count(), 0, ',', '.') }}</p>
        <p class="mt-0.5 text-xs text-slate-500">Sesuai filter yang dipilih</p>
    </div>
    <div class="dashboard-stat rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Jabatan Struktural Aktif</p>
        <p class="mt-1 text-xl font-bold text-emerald-700 sm:text-2xl">{{ number_format($totalStruktural, 0, ',', '.') }}</p>
        <p class="mt-0.5 text-xs text-slate-500">Tanggal selesai kosong atau belum lewat</p>
    </div>
    <div class="dashboard-stat rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Riwayat Jabatan</p>
        <p class="mt-1 text-xl font-bold text-slate-900 sm:text-2xl">{{ number_format($totalRiwayat, 0, ',', '.') }}</p>
        <p class="mt-0.5 text-xs text-slate-500">Baris riwayat jabatan</p>
    </div>
</div>

@forelse ($grupDosen as $grup)
    @php
        $dosen = $grup['dosen'];
        $ringkasDosen = $grup['ringkasan'];
        $unitKerja = $grup['unit_kerja'] ?? $dosen->pegawai?->unitKerja?->nama ?? '-';
    @endphp
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 bg-slate-50 px-5 py-3">
            <div>
                <h3 class="text-sm font-semibold text-slate-900">{{ $dosen->nama }}</h3>
                <p class="mt-0.5 text-xs text-slate-600">
                    NIDN: <span class="font-mono">{{ $dosen->nidn }}</span>
                    &middot; {{ $dosen->prodi?->nama ?? '-' }}
                    &middot; Jabatan akademik: {{ $dosen->jabatan_akademik ?? '-' }}
                    &middot; Unit kerja: {{ $unitKerja }}
                </p>
            </div>
            <div class="flex flex-wrap gap-2 text-xs">
                <span class="rounded-full bg-emerald-100 px-2.5 py-1 font-semibold text-emerald-800">
                    Struktural aktif: {{ $ringkasDosen['struktural_aktif'] }}
                </span>
                <span class="rounded-full bg-slate-100 px-2.5 py-1 font-semibold text-slate-800">
                    {{ number_format($ringkasDosen['jumlah_riwayat'], 0, ',', '.') }} riwayat
                </span>
            </div>
        </div>

        <p class="tabel-petunjuk">Geser tabel ke samping untuk melihat seluruh kolom.</p>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[720px] text-left text-sm">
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
                    @forelse ($grup['baris'] as $item)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $item['jabatan'] }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $item['unit_kerja'] }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $item['tanggal_mulai'] }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $item['tanggal_selesai'] }}</td>
                            <td class="px-4 py-3">
                                <span @class([
                                    'rounded-full px-2 py-0.5 text-xs font-semibold',
                                    'bg-emerald-100 text-emerald-800' => $item['aktif'],
                                    'bg-slate-100 text-slate-600' => ! $item['aktif'],
                                ])>{{ $item['status_label'] }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-slate-500">Belum ada riwayat jabatan struktural.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@empty
    <div class="rounded-2xl border border-slate-200 bg-white px-5 py-12 text-center shadow-sm">
        <p class="text-sm font-medium text-slate-700">Belum ada data tugas tambahan sesuai filter yang dipilih.</p>
        <p class="mt-1 text-xs text-slate-500">Coba ubah program studi, dosen, atau kata kunci pencarian.</p>
    </div>
@endforelse
