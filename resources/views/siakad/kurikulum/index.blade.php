@extends('layouts.app')

@section('judul', 'Kurikulum')

@section('konten')
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <form method="GET" action="{{ route('kurikulum.index') }}" class="flex flex-wrap items-center gap-2">
                <input type="search" name="q" value="{{ $kataKunci }}" placeholder="Cari nama kurikulum"
                       class="w-64 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Cari</button>
                @if ($kataKunci)
                    <a href="{{ route('kurikulum.index') }}" class="text-sm text-slate-600 hover:text-slate-900">Reset</a>
                @endif
            </form>

            @if (auth()->user()->isAdminAkademik())
                <a href="{{ route('kurikulum.create') }}"
                   class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                    Tambah Kurikulum
                </a>
            @endif
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Nama Kurikulum</th>
                            <th class="px-5 py-3">Program Studi</th>
                            <th class="px-5 py-3">Tahun Mulai</th>
                            <th class="px-5 py-3">Mata Kuliah</th>
                            <th class="px-5 py-3">Status</th>
                            @if (auth()->user()->isAdminAkademik())
                                <th class="px-5 py-3 text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($daftarKurikulum as $kurikulum)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3 font-medium text-slate-700">{{ $kurikulum->nama }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $kurikulum->prodi?->nama ?? '-' }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $kurikulum->tahun_mulai }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $kurikulum->mata_kuliah_count }}</td>
                                <td class="px-5 py-3">
                                    <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $kurikulum->is_aktif ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                                        {{ $kurikulum->is_aktif ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                @if (auth()->user()->isAdminAkademik())
                                    <td class="px-5 py-3">
                                        <div class="flex justify-end gap-2">
                                            <a href="{{ route('kurikulum.edit', $kurikulum) }}"
                                               class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Ubah</a>
                                            <form method="POST" action="{{ route('kurikulum.destroy', $kurikulum) }}"
                                                  onsubmit="return confirm('Hapus kurikulum {{ $kurikulum->nama }}?');">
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
                                <td colspan="6" class="px-5 py-10 text-center text-slate-500">Belum ada data kurikulum.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $daftarKurikulum->links() }}
        </div>
    </div>
@endsection
