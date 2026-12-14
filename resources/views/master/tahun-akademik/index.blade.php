@extends('layouts.app')

@section('judul', 'Tahun Akademik')

@section('konten')
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <form method="GET" action="{{ route('tahun-akademik.index') }}" class="flex flex-wrap items-center gap-2">
                <input type="search" name="q" value="{{ $kataKunci }}" placeholder="Cari tahun, contoh 2026"
                       class="w-64 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Cari</button>
                @if ($kataKunci)
                    <a href="{{ route('tahun-akademik.index') }}" class="text-sm text-slate-600 hover:text-slate-900">Reset</a>
                @endif
            </form>

            @if (auth()->user()->bisaMengubahMasterData())
                <a href="{{ route('tahun-akademik.create') }}"
                   class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                    Tambah Tahun Akademik
                </a>
            @endif
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Tahun Akademik</th>
                            <th class="px-5 py-3">Semester</th>
                            <th class="px-5 py-3">Status</th>
                            @if (auth()->user()->bisaMengubahMasterData())
                                <th class="px-5 py-3 text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($daftarTahunAkademik as $tahunAkademik)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3 font-medium text-slate-700">{{ $tahunAkademik->tahun }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ \App\Models\TahunAkademik::LABEL_SEMESTER[$tahunAkademik->semester] ?? $tahunAkademik->semester }}</td>
                                <td class="px-5 py-3">
                                    @if ($tahunAkademik->is_aktif)
                                        <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-800">Aktif</span>
                                    @else
                                        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">Tidak aktif</span>
                                    @endif
                                </td>
                                @if (auth()->user()->bisaMengubahMasterData())
                                    <td class="px-5 py-3">
                                        <div class="flex justify-end gap-2">
                                            <a href="{{ route('tahun-akademik.edit', $tahunAkademik) }}"
                                               class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Ubah</a>
                                            <form method="POST" action="{{ route('tahun-akademik.destroy', $tahunAkademik) }}"
                                                  onsubmit="return confirm('Hapus tahun akademik {{ $tahunAkademik->label }}? Tindakan ini tidak bisa dibatalkan.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-50">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-5 py-10 text-center text-slate-500">Data tahun akademik tidak ditemukan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $daftarTahunAkademik->links() }}
        </div>
    </div>
@endsection
