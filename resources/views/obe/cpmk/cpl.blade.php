@extends('layouts.app')

@section('judul', 'Pemetaan CPMK ke CPL')

@section('konten')
    <div class="space-y-5">
        <div class="poles-card poles-card-pad">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="poles-heading-md">Pemetaan CPMK ke CPL</h2>
                    <p class="mt-1 text-sm poles-body">
                        CPMK: <strong>{{ $cpmk->kode }}</strong> &mdash; {{ $cpmk->deskripsi }}
                    </p>
                </div>
                <a href="{{ route('obe.cpmk.index') }}" class="poles-btn poles-btn-secondary">Kembali</a>
            </div>

            @if (session('sukses'))
                <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    {{ session('sukses') }}
                </div>
            @endif

            <form method="POST" action="{{ route('obe.cpmk.cpl.simpan', $cpmk) }}" class="mt-5 space-y-4">
                @csrf
                <div class="overflow-x-auto">
                    <table class="tabel-kartu min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-4 py-3 text-left font-semibold text-slate-700">CPL</th>
                                <th class="px-4 py-3 text-left font-semibold text-slate-700">Kategori</th>
                                <th class="px-4 py-3 text-left font-semibold text-slate-700">Pilih</th>
                                <th class="px-4 py-3 text-left font-semibold text-slate-700">Bobot</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($daftarCpl as $cpl)
                                @php $pilih = $terpilih->get($cpl->id); @endphp
                                <tr>
                                    <td class="px-4 py-3 text-slate-700">
                                        <span class="font-medium text-slate-900">{{ $cpl->kode }}</span>
                                        <span class="block text-xs text-slate-500">{{ $cpl->deskripsi }}</span>
                                    </td>
                                    <td class="px-4 py-3 text-slate-700">{{ str_replace('_', ' ', $cpl->kategori) }}</td>
                                    <td class="px-4 py-3">
                                        <input type="checkbox" name="cpl[{{ $cpl->id }}][aktif]" value="1"
                                               @checked($pilih)
                                               class="h-4 w-4 rounded border-slate-300" style="accent-color: var(--tema-utama);">
                                    </td>
                                    <td class="px-4 py-3">
                                        <input type="number" step="0.01" name="cpl[{{ $cpl->id }}][bobot]"
                                               value="{{ $pilih?->pivot->bobot }}"
                                               class="w-24 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-4 py-6 text-center text-sm text-slate-500">
                                        Belum ada CPL untuk program studi ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="poles-btn poles-btn-primary">Simpan Pemetaan</button>
                </div>
            </form>
        </div>
    </div>
@endsection
