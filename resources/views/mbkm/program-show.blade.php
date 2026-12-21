@extends('layouts.app')

@section('judul', 'Detail Program MBKM')

@section('konten')
    <div class="space-y-5">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-indigo-600">{{ $program->label_jenis }}</p>
                    <h2 class="mt-1 text-lg font-semibold text-slate-900">{{ $program->nama }}</h2>
                    <p class="text-sm text-slate-500">
                        {{ $program->mitra ?? '-' }} &middot; {{ $program->tahunAkademik?->label }} &middot; {{ $program->sks_akui }} SKS
                    </p>
                </div>
                <a href="{{ route('mbkm.index') }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali</a>
            </div>
            @if ($program->deskripsi)
                <p class="mt-4 text-sm text-slate-700">{{ $program->deskripsi }}</p>
            @endif
            <div class="mt-4 flex flex-wrap items-center gap-3 text-sm text-slate-600">
                <span>Periode: {{ $program->tanggal_mulai?->format('d/m/Y') ?? '-' }} s.d. {{ $program->tanggal_selesai?->format('d/m/Y') ?? '-' }}</span>
                <span>Kuota: {{ $program->pendaftar->count() }}/{{ $program->kuota }}</span>
                <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $program->status === 'buka' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">{{ $program->label_status }}</span>
            </div>
            @if (auth()->user()->isMahasiswa() && $program->status === 'buka' && ! $sudahDaftar)
                <form method="POST" action="{{ route('mbkm.daftar', $program) }}" class="mt-4">
                    @csrf
                    <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">Daftar Program Ini</button>
                </form>
            @endif
        </div>

        @if (auth()->user()->isAdminAkademik())
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h3 class="text-sm font-semibold text-slate-900">Peserta Program</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-5 py-3">Mahasiswa</th>
                                <th class="px-5 py-3">Tanggal Daftar</th>
                                <th class="px-5 py-3">Pembimbing</th>
                                <th class="px-5 py-3">Status</th>
                                <th class="px-5 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($program->pendaftar as $item)
                                <tr>
                                    <td class="px-5 py-3">
                                        <p class="font-medium text-slate-800">{{ $item->mahasiswa?->nama }}</p>
                                        <p class="text-xs text-slate-500">{{ $item->mahasiswa?->nim }} &middot; {{ $item->mahasiswa?->prodi?->nama }}</p>
                                    </td>
                                    <td class="px-5 py-3 text-slate-600">{{ $item->tanggal_daftar?->format('d/m/Y') ?? '-' }}</td>
                                    <td class="px-5 py-3 text-slate-600">{{ $item->dosenPembimbing?->nama ?? '-' }}</td>
                                    <td class="px-5 py-3 text-slate-600">{{ $item->label_status }}</td>
                                    <td class="px-5 py-3 text-right">
                                        <a href="{{ route('mbkm.pendaftaran.show', $item) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Detail</a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-5 py-8 text-center text-slate-500">Belum ada peserta.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
@endsection
