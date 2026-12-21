@extends('layouts.app')

@section('judul', 'RPL')

@section('konten')
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Rekognisi Pembelajaran Lampau (RPL)</h2>
                <p class="text-sm text-slate-500">Pengakuan mata kuliah dari sertifikat, transkrip, atau pengalaman kerja.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                @if (auth()->user()->isMahasiswa())
                    <a href="{{ route('rpl.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Ajukan RPL</a>
                @endif
                @if (auth()->user()->isAdminAkademik())
                    <a href="{{ route('rpl.laporan') }}" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Laporan RPL</a>
                @endif
            </div>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-5 py-4">
                <h3 class="text-sm font-semibold text-slate-900">Daftar Pengajuan</h3>
                <form method="GET" action="{{ route('rpl.index') }}" class="flex flex-wrap items-end gap-2">
                    <select name="status" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm">
                        <option value="">Semua status</option>
                        @foreach (\App\Models\RplPengajuan::STATUS as $nilai => $label)
                            <option value="{{ $nilai }}" @selected((string) $statusTerpilih === (string) $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="rounded-lg bg-slate-800 px-3 py-1.5 text-xs font-medium text-white hover:bg-slate-700">Filter</button>
                </form>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Mahasiswa</th>
                            <th class="px-5 py-3">Tanggal</th>
                            <th class="px-5 py-3">Jumlah MK</th>
                            <th class="px-5 py-3">Asesor</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($daftar as $item)
                            @php $asesor = $item->mataKuliah->pluck('asesor.nama')->filter()->unique()->implode(', '); @endphp
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3">
                                    <p class="font-medium text-slate-800">{{ $item->mahasiswa?->nama ?? '-' }}</p>
                                    <p class="text-xs text-slate-500">{{ $item->mahasiswa?->nim }} &middot; {{ $item->mahasiswa?->prodi?->nama }}</p>
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->tanggal_pengajuan?->format('d/m/Y') ?? '-' }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->mata_kuliah_count }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $asesor ?: '-' }}</td>
                                <td class="px-5 py-3">
                                    <span @class([
                                        'rounded-full px-2.5 py-1 text-xs font-semibold',
                                        'bg-emerald-100 text-emerald-800' => $item->status === 'disetujui',
                                        'bg-sky-100 text-sky-800' => in_array($item->status, ['verifikasi', 'dinilai'], true),
                                        'bg-slate-100 text-slate-700' => $item->status === 'diajukan',
                                        'bg-rose-100 text-rose-800' => $item->status === 'ditolak',
                                    ])>{{ $item->label_status }}</span>
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <a href="{{ route('rpl.show', $item) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-8 text-center text-slate-500">Belum ada pengajuan RPL.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-4 py-3">{{ $daftar->links() }}</div>
        </div>
    </div>
@endsection
