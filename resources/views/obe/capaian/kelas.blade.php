@extends('layouts.app')

@section('judul', 'Capaian CPMK Kelas')

@section('konten')
    <div class="space-y-5">
        <div class="poles-card poles-card-pad">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="poles-heading-md">Capaian CPMK Kelas</h2>
                    <p class="mt-1 text-sm poles-body">
                        {{ $kelas->mataKuliah?->kode }} &mdash; {{ $kelas->mataKuliah?->nama }} ({{ $kelas->kode_kelas }})
                    </p>
                </div>
                <a href="{{ route('obe.capaian.mapping', $kelas) }}" class="poles-btn poles-btn-secondary">Pemetaan</a>
            </div>

            <div class="mt-5 overflow-x-auto">
                <table class="tabel-kartu min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold text-slate-700">Mahasiswa</th>
                            @foreach ($cpmkList as $cpmk)
                                <th class="px-4 py-3 text-left font-semibold text-slate-700">{{ $cpmk->kode }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($matriks as $baris)
                            <tr>
                                <td class="px-4 py-3 font-medium text-slate-900">
                                    {{ $baris['mahasiswa']->nama ?? $baris['mahasiswa']->nim ?? '-' }}
                                </td>
                                @foreach ($cpmkList as $cpmk)
                                    @php $capaian = $baris['nilai'][$cpmk->id] ?? null; @endphp
                                    <td class="px-4 py-3 text-slate-700">
                                        @if ($capaian)
                                            {{ $capaian->nilai }} <span class="text-xs text-slate-500">({{ $capaian->skala }})</span>
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ count($cpmkList) + 1 }}" class="px-4 py-6 text-center text-sm text-slate-500">
                                    Belum ada data capaian.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if (! empty($statistik))
                <div class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($cpmkList as $cpmk)
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                            <p class="text-sm font-semibold text-slate-900">{{ $cpmk->kode }}</p>
                            <p class="mt-1 text-xs text-slate-500">
                                Rata-rata: {{ $statistik[$cpmk->id]['rata'] ?? '-' }} &middot;
                                Lulus: {{ $statistik[$cpmk->id]['persen_lulus'] ?? '-' }}%
                            </p>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
@endsection
