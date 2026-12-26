@extends('layouts.app')

@section('judul', 'CPMK')

@section('konten')
    <div class="space-y-5">
        <div class="poles-card poles-card-pad">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="poles-heading-md">Capaian Pembelajaran Mata Kuliah (CPMK)</h2>
                    <p class="mt-1 text-sm poles-body">Daftar CPMK per mata kuliah.</p>
                </div>
                <a href="{{ route('obe.cpmk.create') }}" class="poles-btn poles-btn-primary">Tambah CPMK</a>
            </div>

            @if (session('sukses'))
                <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    {{ session('sukses') }}
                </div>
            @endif

            <form method="GET" action="{{ route('obe.cpmk.index') }}" class="mt-4 grid gap-3 md:grid-cols-3">
                <select name="mata_kuliah_id" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Semua Mata Kuliah</option>
                    @foreach ($daftarMk as $mk)
                        <option value="{{ $mk->id }}" @selected(request('mata_kuliah_id') == $mk->id)>
                            {{ $mk->kode }} &mdash; {{ $mk->nama }}
                        </option>
                    @endforeach
                </select>
                <button type="submit" class="poles-btn poles-btn-secondary" style="min-height:40px;">Filter</button>
                <a href="{{ route('obe.cpmk.index') }}" class="poles-btn poles-btn-secondary" style="min-height:40px;">Reset</a>
            </form>

            <div class="mt-5 overflow-x-auto">
                <table class="tabel-kartu min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold text-slate-700">Kode</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-700">Mata Kuliah</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-700">Deskripsi</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-700">Urutan</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-700">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($daftar as $item)
                            <tr>
                                <td class="px-4 py-3 font-medium text-slate-900">{{ $item->kode }}</td>
                                <td class="px-4 py-3 text-slate-700">
                                    {{ $item->mataKuliah?->kode }} &mdash; {{ $item->mataKuliah?->nama }}
                                </td>
                                <td class="px-4 py-3 text-slate-700">{{ $item->deskripsi }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $item->urutan }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap gap-2">
                                        <a href="{{ route('obe.cpmk.edit', $item) }}"
                                           class="poles-btn poles-btn-secondary" style="min-height:32px;padding:4px 12px;font-size:12px;">
                                            Ubah
                                        </a>
                                        <a href="{{ route('obe.cpmk.cpl', $item) }}"
                                           class="poles-btn poles-btn-secondary" style="min-height:32px;padding:4px 12px;font-size:12px;">
                                            CPL
                                        </a>
                                        <form method="POST" action="{{ route('obe.cpmk.destroy', $item) }}"
                                              onsubmit="return confirm('Hapus CPMK ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="poles-btn" style="min-height:32px;padding:4px 12px;font-size:12px;border-color:#fecaca;color:#b91c1c;background:#fff;">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-6 text-center text-sm text-slate-500">
                                    Belum ada CPMK. Tambahkan CPMK pertama.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $daftar->links() }}
            </div>
        </div>
    </div>
@endsection
