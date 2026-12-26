@extends('layouts.app')

@section('judul', 'Matriks CPL ke Mata Kuliah')

@section('konten')
    <div class="space-y-5">
        <div class="poles-card poles-card-pad">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="poles-heading-md">Matriks CPL ke Mata Kuliah</h2>
                    <p class="mt-1 text-sm poles-body">
                        CPL: <strong>{{ $cpl->kode }}</strong> &mdash; {{ $cpl->deskripsi }}
                    </p>
                </div>
                <a href="{{ route('obe.cpl.index') }}" class="poles-btn poles-btn-secondary">Kembali</a>
            </div>

            @if (session('sukses'))
                <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    {{ session('sukses') }}
                </div>
            @endif

            <form method="POST" action="{{ route('obe.cpl.matriks.simpan', $cpl) }}" class="mt-5 space-y-4">
                @csrf
                <div class="overflow-x-auto">
                    <table class="tabel-kartu min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-4 py-3 text-left font-semibold text-slate-700">Mata Kuliah</th>
                                <th class="px-4 py-3 text-left font-semibold text-slate-700">Semester</th>
                                <th class="px-4 py-3 text-left font-semibold text-slate-700">Pilih</th>
                                <th class="px-4 py-3 text-left font-semibold text-slate-700">Bobot</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($daftarMk as $mk)
                                @php $pilih = $terpilih->get($mk->id); @endphp
                                <tr>
                                    <td class="px-4 py-3 text-slate-700">
                                        <span class="font-medium text-slate-900">{{ $mk->kode }}</span>
                                        <span class="block text-xs text-slate-500">{{ $mk->nama }}</span>
                                    </td>
                                    <td class="px-4 py-3 text-slate-700">{{ $mk->semester ?? '-' }}</td>
                                    <td class="px-4 py-3">
                                        <input type="checkbox" name="mk[{{ $mk->id }}][aktif]" value="1"
                                               @checked($pilih)
                                               class="h-4 w-4 rounded border-slate-300" style="accent-color: var(--tema-utama);">
                                    </td>
                                    <td class="px-4 py-3">
                                        <input type="number" step="0.01" name="mk[{{ $mk->id }}][bobot]"
                                               value="{{ $pilih?->pivot->bobot }}"
                                               class="w-24 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-4 py-6 text-center text-sm text-slate-500">
                                        Belum ada mata kuliah untuk program studi ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="poles-btn poles-btn-primary">Simpan Matriks</button>
                </div>
            </form>
        </div>
    </div>
@endsection
