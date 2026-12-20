@extends('layouts.app')

@section('judul', 'Peserta Wisuda '.$wisuda->tahun_wisuda)

@section('konten')
    <div class="space-y-5">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg font-semibold text-slate-900">Wisuda {{ $wisuda->tahun_wisuda }}</h2>
                    <p class="text-sm text-slate-500">
                        {{ $wisuda->tanggal_wisuda?->locale('id')->translatedFormat('d F Y') ?? '-' }}
                        &middot; {{ $wisuda->lokasi ?? '-' }}
                        &middot; Kuota {{ $wisuda->kuota }} (aktif {{ $wisuda->pesertaAktif()->count() }}, sisa {{ $wisuda->sisaKuota() }})
                    </p>
                </div>
                <a href="{{ route('wisuda.index') }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali</a>
            </div>
        </div>

        @include('master.partials.kesalahan-validasi')

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-5 py-4">
                <h3 class="text-sm font-semibold text-slate-900">Daftar Peserta</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Mahasiswa</th>
                            <th class="px-5 py-3">Tanggal Daftar</th>
                            <th class="px-5 py-3">Tamu</th>
                            <th class="px-5 py-3">Status</th>
                            @if ($bisaKelola)
                                <th class="px-5 py-3 text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($wisuda->peserta as $peserta)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3">
                                    <p class="font-medium text-slate-800">{{ $peserta->mahasiswa?->nama }}</p>
                                    <p class="text-xs text-slate-500">{{ $peserta->mahasiswa?->nim }} &middot; {{ $peserta->mahasiswa?->prodi?->nama }}</p>
                                    @if ($peserta->catatan)
                                        <p class="text-xs text-slate-500">{{ $peserta->catatan }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ $peserta->tanggal_daftar?->format('d/m/Y') ?? '-' }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $peserta->jumlah_tamu }}</td>
                                <td class="px-5 py-3">
                                    <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $peserta->status === 'dibatalkan' ? 'bg-rose-100 text-rose-800' : ($peserta->status === 'hadir' ? 'bg-emerald-100 text-emerald-800' : 'bg-sky-100 text-sky-800') }}">{{ $peserta->label_status }}</span>
                                </td>
                                @if ($bisaKelola)
                                    <td class="px-5 py-3 text-right">
                                        <form method="POST" action="{{ route('wisuda.peserta.update', $peserta) }}" class="flex flex-wrap items-center justify-end gap-2">
                                            @csrf
                                            <input name="jumlah_tamu" type="number" min="0" max="10" value="{{ $peserta->jumlah_tamu }}" class="w-16 rounded-lg border border-slate-300 px-2 py-1.5 text-xs" aria-label="Jumlah tamu">
                                            <select name="status" class="rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-xs" aria-label="Status peserta">
                                                @foreach (\App\Models\WisudaPeserta::STATUS as $nilai => $label)
                                                    <option value="{{ $nilai }}" @selected($peserta->status === $nilai)>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                            <button type="submit" class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700">Simpan</button>
                                        </form>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="{{ $bisaKelola ? 5 : 4 }}" class="px-5 py-10 text-center text-slate-500">Belum ada peserta wisuda.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
