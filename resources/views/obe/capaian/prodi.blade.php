@extends('layouts.app')

@section('judul', 'Capaian OBE Program Studi')

@section('konten')
    <div class="space-y-5">
        <div class="poles-card poles-card-pad">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="poles-heading-md">Capaian OBE Program Studi</h2>
                    <p class="mt-1 text-sm poles-body">Persentase ketercapaian CPL per program studi dan tahun akademik.</p>
                </div>
            </div>

            <form method="GET" action="{{ route('obe.capaian.prodi') }}" class="mt-4 grid gap-3 md:grid-cols-3">
                <select name="prodi_id" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach ($daftarProdi as $p)
                        <option value="{{ $p->id }}" @selected($prodi->id == $p->id)>{{ $p->nama }}</option>
                    @endforeach
                </select>
                <select name="tahun_akademik_id" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach ($daftarTahun as $t)
                        <option value="{{ $t->id }}" @selected($tahun?->id == $t->id)>{{ $t->tahun }} {{ $t->semester }}</option>
                    @endforeach
                </select>
                <button type="submit" class="poles-btn poles-btn-primary" style="min-height:40px;">Tampilkan</button>
            </form>

            <div class="mt-6 space-y-4">
                <h3 class="text-sm font-semibold text-slate-900">Ketercapaian CPL</h3>
                @forelse ($cplList as $cpl)
                    @php $nilai = $cplNilai[$cpl->id]; @endphp
                    <div>
                        <div class="flex items-center justify-between text-sm">
                            <span class="font-medium text-slate-900">{{ $cpl->kode }} &mdash; {{ str_replace('_', ' ', $cpl->kategori) }}</span>
                            <span class="text-slate-600">{{ $nilai !== null ? $nilai.'%' : '-' }}</span>
                        </div>
                        <div class="mt-1 h-3 overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full" style="width: {{ min(100, (float) ($nilai ?? 0)) }}%; background-color: var(--tema-utama);"></div>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">Belum ada CPL untuk program studi ini.</p>
                @endforelse
            </div>

            @if (! empty($kelasList))
                <div class="mt-6">
                    <h3 class="text-sm font-semibold text-slate-900">Kelas yang Dihitung</h3>
                    <ul class="mt-2 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($kelasList as $kelas)
                            <li class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700">
                                {{ $kelas->mataKuliah?->kode }} &mdash; {{ $kelas->kode_kelas }}
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    </div>
@endsection
