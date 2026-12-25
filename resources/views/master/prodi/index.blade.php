@extends('layouts.app')

@section('judul', 'Program Studi')

@section('konten')
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <form method="GET" action="{{ route('prodi.index') }}" class="flex flex-wrap items-center gap-2">
                <input type="search" name="q" value="{{ $kataKunci }}" placeholder="Cari kode atau nama prodi"
                       class="w-64 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Cari</button>
                @if ($kataKunci)
                    <a href="{{ route('prodi.index') }}" class="text-sm text-slate-600 hover:text-slate-900">Reset</a>
                @endif
            </form>

            @if (auth()->user()->bisaMengubahMasterData())
                <a href="{{ route('prodi.create') }}"
                   class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                    Tambah Program Studi
                </a>
            @endif
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Kode Prodi</th>
                            <th class="px-5 py-3">Nama Program Studi</th>
                            <th class="px-5 py-3">Jenjang</th>
                            @if (\App\Models\Fakultas::ada())
                                <th class="px-5 py-3">Fakultas</th>
                            @endif
                            <th class="px-5 py-3">Ketua Program Studi</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3">Mahasiswa</th>
                            @if (auth()->user()->bisaMengubahMasterData())
                                <th class="px-5 py-3 text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($daftarProdi as $prodi)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3 font-medium text-slate-700">{{ $prodi->kode_prodi }}</td>
                                <td class="px-5 py-3">{{ $prodi->nama }}</td>
                                <td class="px-5 py-3">
                                    <span class="rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700">{{ $prodi->jenjang }}</span>
                                </td>
                                @if (\App\Models\Fakultas::ada())
                                    <td class="px-5 py-3 text-slate-600">{{ $prodi->fakultas?->nama ?? '-' }}</td>
                                @endif
                                <td class="px-5 py-3 text-slate-700">
                                    {{ $prodi->ketua_prodi_lengkap ?: '-' }}
                                    @if ($prodi->ketua_prodi_nidn)
                                        <span class="block font-mono text-[11px] text-slate-500">{{ $prodi->ketua_prodi_nidn }}</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    @if ($prodi->aktif)
                                        <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">Aktif</span>
                                    @else
                                        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ $prodi->mahasiswa_count }}</td>
                                @if (auth()->user()->bisaMengubahMasterData())
                                    <td class="px-5 py-3">
                                        <div class="flex justify-end gap-2">
                                            <form method="POST" action="{{ route('prodi.toggle-aktif', $prodi) }}">
                                                @csrf
                                                <button type="submit"
                                                        class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">
                                                    {{ $prodi->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </button>
                                            </form>
                                            <a href="{{ route('prodi.edit', $prodi) }}"
                                               class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Ubah</a>
                                            <form method="POST" action="{{ route('prodi.destroy', $prodi) }}"
                                                  onsubmit="return confirm('Hapus program studi {{ $prodi->nama }}? Tindakan ini tidak bisa dibatalkan.');">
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
                                <td colspan="8" class="px-5 py-10 text-center text-slate-500">Data program studi tidak ditemukan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $daftarProdi->links() }}
        </div>
    </div>
@endsection
