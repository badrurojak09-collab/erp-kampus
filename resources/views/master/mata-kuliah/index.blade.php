@extends('layouts.app')

@section('judul', 'Mata Kuliah')

@section('konten')
    <div class="space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <form method="GET" action="{{ route('mata-kuliah.index') }}" class="flex flex-wrap items-end gap-2">
                <div>
                    <label for="q" class="mb-1 block text-xs font-medium text-slate-500">Cari</label>
                    <input id="q" type="search" name="q" value="{{ $kataKunci }}" placeholder="Kode atau nama mata kuliah"
                           class="w-56 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                </div>
                <div>
                    <label for="prodi" class="mb-1 block text-xs font-medium text-slate-500">Program Studi</label>
                    <select id="prodi" name="prodi"
                            class="w-48 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                        <option value="">Semua prodi</option>
                        @foreach ($daftarProdi as $prodi)
                            <option value="{{ $prodi->id }}" @selected((int) $prodiTerpilih === $prodi->id)>{{ $prodi->jenjang }} - {{ $prodi->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Cari</button>
                @if ($kataKunci || $prodiTerpilih)
                    <a href="{{ route('mata-kuliah.index') }}" class="pb-2 text-sm text-slate-600 hover:text-slate-900">Reset</a>
                @endif
            </form>

            @if (auth()->user()->bisaMengubahMasterData())
                <a href="{{ route('mata-kuliah.create') }}"
                   class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                    Tambah Mata Kuliah
                </a>
            @endif
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Kode</th>
                            <th class="px-5 py-3">Nama Mata Kuliah</th>
                            <th class="px-5 py-3">SKS</th>
                            <th class="px-5 py-3">Semester</th>
                            <th class="px-5 py-3">Program Studi</th>
                            <th class="px-5 py-3">Jenis</th>
                            @if (auth()->user()->bisaMengubahMasterData())
                                <th class="px-5 py-3 text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($daftarMataKuliah as $mataKuliah)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3 font-medium text-slate-700">{{ $mataKuliah->kode }}</td>
                                <td class="px-5 py-3">{{ $mataKuliah->nama }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $mataKuliah->sks }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $mataKuliah->semester }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $mataKuliah->prodi?->nama ?? '-' }}</td>
                                <td class="px-5 py-3">
                                    <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $mataKuliah->jenis === 'wajib' ? 'bg-indigo-50 text-indigo-700' : 'bg-amber-50 text-amber-700' }}">
                                        {{ $mataKuliah->label_jenis }}
                                    </span>
                                </td>
                                @if (auth()->user()->bisaMengubahMasterData())
                                    <td class="px-5 py-3">
                                        <div class="flex justify-end gap-2">
                                            <a href="{{ route('mata-kuliah.edit', $mataKuliah) }}"
                                               class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Ubah</a>
                                            <form method="POST" action="{{ route('mata-kuliah.destroy', $mataKuliah) }}"
                                                  onsubmit="return confirm('Hapus mata kuliah {{ $mataKuliah->nama }}? Tindakan ini tidak bisa dibatalkan.');">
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
                                <td colspan="7" class="px-5 py-10 text-center text-slate-500">Data mata kuliah tidak ditemukan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $daftarMataKuliah->links() }}
        </div>
    </div>
@endsection
