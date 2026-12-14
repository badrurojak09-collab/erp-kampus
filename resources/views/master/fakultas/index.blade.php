@extends('layouts.app')

@section('judul', 'Fakultas')

@section('konten')
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <form method="GET" action="{{ route('fakultas.index') }}" class="flex flex-wrap items-center gap-2">
                <input type="search" name="q" value="{{ $kataKunci }}" placeholder="Cari kode atau nama fakultas"
                       class="w-64 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Cari</button>
                @if ($kataKunci)
                    <a href="{{ route('fakultas.index') }}" class="text-sm text-slate-600 hover:text-slate-900">Reset</a>
                @endif
            </form>

            @if (auth()->user()->bisaMengubahMasterData())
                <a href="{{ route('fakultas.create') }}"
                   class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                    Tambah Fakultas
                </a>
            @endif
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Kode</th>
                            <th class="px-5 py-3">Nama Fakultas</th>
                            <th class="px-5 py-3">Dekan</th>
                            <th class="px-5 py-3">Jumlah Prodi</th>
                            @if (auth()->user()->bisaMengubahMasterData())
                                <th class="px-5 py-3 text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($daftarFakultas as $fakultas)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3 font-medium text-slate-700">{{ $fakultas->kode }}</td>
                                <td class="px-5 py-3">{{ $fakultas->nama }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $fakultas->dekan ?? '-' }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $fakultas->prodi_count }}</td>
                                @if (auth()->user()->bisaMengubahMasterData())
                                    <td class="px-5 py-3">
                                        <div class="flex justify-end gap-2">
                                            <a href="{{ route('fakultas.edit', $fakultas) }}"
                                               class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">
                                                Ubah
                                            </a>
                                            <form method="POST" action="{{ route('fakultas.destroy', $fakultas) }}"
                                                  onsubmit="return confirm('Hapus fakultas {{ $fakultas->nama }}? Tindakan ini tidak bisa dibatalkan.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-50">
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-10 text-center text-slate-500">Data fakultas tidak ditemukan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $daftarFakultas->links() }}
        </div>
    </div>
@endsection
