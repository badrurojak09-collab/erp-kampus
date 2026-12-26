@extends('layouts.app')

@section('judul', 'Pemetaan Komponen Nilai ke CPMK')

@section('konten')
    <div class="space-y-5">
        <div class="poles-card poles-card-pad">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="poles-heading-md">Pemetaan Komponen Nilai ke CPMK</h2>
                    <p class="mt-1 text-sm poles-body">
                        Kelas: <strong>{{ $kelas->mataKuliah?->kode }} &mdash; {{ $kelas->mataKuliah?->nama }}</strong>
                        ({{ $kelas->kode_kelas }})
                    </p>
                </div>
                <a href="{{ route('obe.capaian.kelas', $kelas) }}" class="poles-btn poles-btn-secondary">Lihat Capaian</a>
            </div>

            @if (session('sukses'))
                <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    {{ session('sukses') }}
                </div>
            @endif

            <form method="POST" action="{{ route('obe.capaian.mapping.simpan', $kelas) }}" class="mt-5 space-y-4">
                @csrf
                @foreach ($komponen as $kom)
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5">
                        <h3 class="text-sm font-semibold text-slate-900">
                            {{ $kom->nama }} <span class="text-xs font-normal text-slate-500">(bobot {{ $kom->bobot }}%)</span>
                        </h3>
                        <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach ($cpmkList as $cpmk)
                                @php $pilih = $terpilih->get($kom->id)?->firstWhere('cpmk_id', $cpmk->id); @endphp
                                <div class="rounded-xl border border-slate-200 bg-white p-3">
                                    <label class="flex items-center gap-2 text-sm font-medium text-slate-700">
                                        <input type="checkbox" name="cpmk[{{ $kom->id }}][{{ $cpmk->id }}][aktif]" value="1"
                                               @checked($pilih)
                                               class="h-4 w-4 rounded border-slate-300" style="accent-color: var(--tema-utama);">
                                        {{ $cpmk->kode }}
                                    </label>
                                    <input type="number" step="0.01" name="cpmk[{{ $kom->id }}][{{ $cpmk->id }}][bobot]"
                                           value="{{ $pilih?->bobot ?? 100 }}" placeholder="Bobot"
                                           class="mt-2 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach

                @if ($komponen->isEmpty())
                    <p class="text-sm text-slate-500">Belum ada komponen nilai pada kelas ini.</p>
                @endif

                <div class="flex justify-end">
                    <button type="submit" class="poles-btn poles-btn-primary">Simpan Pemetaan</button>
                </div>
            </form>
        </div>
    </div>
@endsection
