@extends('layouts.app')

@section('judul', 'Detail KRS')

@section('konten')
    <div class="space-y-5">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-indigo-600">{{ $krs->tahunAkademik?->label }}</p>
                    <h2 class="text-lg font-semibold text-slate-900">{{ $krs->mahasiswa?->nama }}</h2>
                    <p class="text-sm text-slate-500">
                        {{ $krs->mahasiswa?->nim }} &middot; {{ $krs->mahasiswa?->prodi?->nama }}
                        &middot; Dosen wali: {{ $krs->mahasiswa?->dosenWali?->nama ?? '-' }}
                    </p>
                </div>
                <div class="text-right">
                    <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">{{ $krs->label_status }}</span>
                    <p class="mt-2 text-sm text-slate-600">{{ $krs->total_sks }} SKS</p>
                </div>
            </div>

            @if ($krs->alasan_penolakan)
                <div class="mt-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    <strong>Alasan penolakan:</strong> {{ $krs->alasan_penolakan }}
                </div>
            @endif

            @if ($krs->penyetuju)
                <p class="mt-3 text-xs text-slate-500">Disetujui oleh {{ $krs->penyetuju->name }} pada {{ $krs->disetujui_at?->locale('id')->translatedFormat('d F Y H:i') }}.</p>
            @endif

            @if (auth()->user()->isAdminAkademik() || auth()->user()->isOperatorProdi())
                <div class="mt-4 flex flex-wrap gap-2">
                    <a href="{{ route('khs.mahasiswa', $krs->mahasiswa) }}"
                       class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Lihat KHS</a>
                    <a href="{{ route('transkrip.mahasiswa', $krs->mahasiswa) }}"
                       class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Lihat Transkrip</a>
                </div>
            @endif
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="text-sm font-semibold text-slate-900">Masa KRS</h3>
                    <p class="text-xs text-slate-500">{{ $masaKrsTeks }}</p>
                </div>
                <span @class([
                    'rounded-full px-2.5 py-1 text-xs font-semibold',
                    'bg-emerald-100 text-emerald-800' => $dalamMasaKrs,
                    'bg-amber-100 text-amber-800' => ! $dalamMasaKrs,
                ])>{{ $dalamMasaKrs ? 'Dalam masa KRS' : 'Di luar masa KRS' }}</span>
            </div>

            @if ($adaOverride)
                <p class="mt-2 text-xs font-medium text-sky-700">Override masa KRS aktif untuk mahasiswa ini.</p>
            @endif

            @if ($daftarOverride->isNotEmpty())
                <ul class="mt-2 space-y-1 text-xs text-slate-600">
                    @foreach ($daftarOverride as $override)
                        <li>
                            {{ $override->created_at?->format('d/m/Y H:i') }} &middot; {{ $override->pengguna?->name ?? '-' }}:
                            {{ $override->alasan }}
                        </li>
                    @endforeach
                </ul>
            @endif

            @if (auth()->user()->isAdminAkademik() && ! $dalamMasaKrs && ! $adaOverride)
                <form method="POST" action="{{ route('pemantauan-krs.override-krs', $krs) }}" class="mt-3 flex flex-wrap items-end gap-2">
                    @csrf
                    <div class="min-w-60 flex-1">
                        <label for="alasan" class="mb-1 block text-xs font-medium text-slate-500">Alasan override (wajib, tercatat di log)</label>
                        <input id="alasan" name="alasan" type="text" required minlength="5" maxlength="1000"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <button type="submit" class="rounded-lg bg-amber-600 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-700">
                        Buka Paksa Masa KRS
                    </button>
                </form>
            @endif
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Kode</th>
                            <th class="px-5 py-3">Mata Kuliah</th>
                            <th class="px-5 py-3">Kelas</th>
                            <th class="px-5 py-3">SKS</th>
                            <th class="px-5 py-3">Jadwal</th>
                            <th class="px-5 py-3">Nilai</th>
                            <th class="px-5 py-3">Huruf</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($krs->items as $item)
                            <tr>
                                <td class="px-5 py-3 font-medium text-slate-700">{{ $item->kelas?->mataKuliah?->kode }}</td>
                                <td class="px-5 py-3">{{ $item->kelas?->mataKuliah?->nama }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->kelas?->kode_kelas }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->sks }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->kelas?->jadwal }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $hasil[$item->kelas_id]['nilai_akhir'] ?? '-' }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $hasil[$item->kelas_id]['huruf'] ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        @can('setujui', $krs)
            @if ($krs->status === 'diajukan')
                <div class="grid gap-4 lg:grid-cols-2">
                    <form method="POST" action="{{ route('persetujuan-krs.setujui', $krs) }}"
                          class="rounded-2xl border border-emerald-200 bg-white p-5 shadow-sm">
                        @csrf
                        <h3 class="text-sm font-semibold text-slate-900">Setujui KRS</h3>
                        <p class="mb-4 text-xs text-slate-500">Pastikan kelas dan beban SKS sesuai.</p>
                        <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
                            Setujui
                        </button>
                    </form>

                    <form method="POST" action="{{ route('persetujuan-krs.tolak', $krs) }}"
                          class="rounded-2xl border border-rose-200 bg-white p-5 shadow-sm">
                        @csrf
                        <h3 class="text-sm font-semibold text-slate-900">Tolak KRS</h3>
                        <label for="alasan_penolakan" class="mt-2 mb-1 block text-xs font-medium text-slate-500">Alasan penolakan (wajib)</label>
                        <textarea id="alasan_penolakan" name="alasan_penolakan" rows="2" required maxlength="500"
                                  class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">{{ old('alasan_penolakan') }}</textarea>
                        @error('alasan_penolakan') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                        <button type="submit" class="mt-3 rounded-lg border border-rose-300 px-4 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-50">
                            Tolak
                        </button>
                    </form>
                </div>
            @endif
        @endcan
    </div>
@endsection
