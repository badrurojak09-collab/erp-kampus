@extends('layouts.app')

@section('judul', 'MBKM')

@section('konten')
    <div class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Merdeka Belajar Kampus Merdeka</h2>
                <p class="text-sm text-slate-500">Program MBKM, pendaftaran, aktivitas, dan konversi nilai.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                @if (auth()->user()->isMahasiswa())
                    <a href="{{ route('mbkm.transkrip') }}" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Transkrip MBKM</a>
                @endif
                @if (auth()->user()->isAdminAkademik())
                    <a href="{{ route('mbkm.laporan') }}" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Laporan MBKM</a>
                    <a href="{{ route('mbkm.program.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Buat Program</a>
                @endif
            </div>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-5 py-4">
                <h3 class="text-sm font-semibold text-slate-900">Daftar Program</h3>
                <form method="GET" action="{{ route('mbkm.index') }}" class="flex flex-wrap items-end gap-2">
                    <select name="status" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm">
                        <option value="">Semua status</option>
                        @foreach (\App\Models\MbkmProgram::STATUS as $nilai => $label)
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
                            <th class="px-5 py-3">Program</th>
                            <th class="px-5 py-3">Mitra</th>
                            <th class="px-5 py-3">Tahun</th>
                            <th class="px-5 py-3">SKS</th>
                            <th class="px-5 py-3">Kuota</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($program as $item)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3">
                                    <p class="font-medium text-slate-800">{{ $item->nama }}</p>
                                    <p class="text-xs text-slate-500">{{ $item->label_jenis }}</p>
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->mitra ?? '-' }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->tahunAkademik?->label ?? '-' }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->sks_akui }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->pendaftar_count }}/{{ $item->kuota }}</td>
                                <td class="px-5 py-3">
                                    <span @class([
                                        'rounded-full px-2.5 py-1 text-xs font-semibold',
                                        'bg-emerald-100 text-emerald-800' => $item->status === 'buka',
                                        'bg-slate-100 text-slate-600' => $item->status !== 'buka',
                                    ])>{{ $item->label_status }}</span>
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <div class="flex flex-wrap justify-end gap-2">
                                        <a href="{{ route('mbkm.program.show', $item) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Detail</a>
                                        @if (auth()->user()->isAdminAkademik())
                                            <a href="{{ route('mbkm.program.edit', $item) }}" class="rounded-lg border border-indigo-200 px-3 py-1.5 text-xs font-medium text-indigo-700 hover:bg-indigo-50">Ubah</a>
                                        @endif
                                        @if (auth()->user()->isMahasiswa() && $item->status === 'buka')
                                            @if (in_array($item->id, $daftarSaya))
                                                <span class="rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-medium text-slate-500">Sudah daftar</span>
                                            @else
                                                <form method="POST" action="{{ route('mbkm.daftar', $item) }}">
                                                    @csrf
                                                    <button type="submit" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700">Daftar</button>
                                                </form>
                                            @endif
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-5 py-8 text-center text-slate-500">Belum ada program MBKM.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-4 py-3">{{ $program->links() }}</div>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-5 py-4">
                <h3 class="text-sm font-semibold text-slate-900">{{ auth()->user()->isMahasiswa() ? 'Pendaftaran Saya' : (auth()->user()->isDosen() ? 'Peserta Bimbingan Saya' : 'Pendaftar') }}</h3>
                <form method="GET" action="{{ route('mbkm.index') }}" class="flex flex-wrap items-end gap-2">
                    <select name="status_pendaftar" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm">
                        <option value="">Semua status</option>
                        @foreach (\App\Models\MbkmPendaftar::STATUS as $nilai => $label)
                            <option value="{{ $nilai }}" @selected((string) $statusPendaftarTerpilih === (string) $nilai)>{{ $label }}</option>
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
                            <th class="px-5 py-3">Program</th>
                            <th class="px-5 py-3">Pembimbing</th>
                            <th class="px-5 py-3">Aktivitas</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($pendaftaran as $item)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3">
                                    <p class="font-medium text-slate-800">{{ $item->mahasiswa?->nama ?? '-' }}</p>
                                    <p class="text-xs text-slate-500">{{ $item->mahasiswa?->nim }} &middot; {{ $item->mahasiswa?->prodi?->nama }}</p>
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->program?->nama ?? '-' }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->dosenPembimbing?->nama ?? '-' }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->aktivitas_count }}</td>
                                <td class="px-5 py-3">
                                    <span @class([
                                        'rounded-full px-2.5 py-1 text-xs font-semibold',
                                        'bg-emerald-100 text-emerald-800' => in_array($item->status, ['berjalan', 'selesai'], true),
                                        'bg-sky-100 text-sky-800' => $item->status === 'diterima',
                                        'bg-slate-100 text-slate-700' => $item->status === 'diajukan',
                                        'bg-rose-100 text-rose-800' => in_array($item->status, ['ditolak', 'batal'], true),
                                    ])>{{ $item->label_status }}</span>
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <a href="{{ route('mbkm.pendaftaran.show', $item) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-8 text-center text-slate-500">Belum ada pendaftaran MBKM.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-4 py-3">{{ $pendaftaran->links() }}</div>
        </div>
    </div>
@endsection
