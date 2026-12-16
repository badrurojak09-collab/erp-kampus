@extends('layouts.app')

@section('judul', 'Dosen')

@section('konten')
    <div class="space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <form method="GET" action="{{ route('dosen.index') }}" class="flex flex-wrap items-end gap-2">
                <div>
                    <label for="q" class="mb-1 block text-xs font-medium text-slate-500">Cari</label>
                    <input id="q" type="search" name="q" value="{{ $kataKunci }}" placeholder="NIDN atau nama dosen"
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
                    <a href="{{ route('dosen.index') }}" class="pb-2 text-sm text-slate-600 hover:text-slate-900">Reset</a>
                @endif
            </form>

            <div class="flex flex-wrap gap-2">
                @if (auth()->user()->isAdminSdm() && ($jumlahTanpaAkun ?? 0) > 0)
                    <form method="POST" action="{{ route('sdm.dosen.sinkron-akun') }}">
                        @csrf
                        <button type="submit" class="rounded-lg border border-indigo-200 bg-indigo-50 px-4 py-2 text-sm font-medium text-indigo-700 hover:bg-indigo-100">
                            Sinkronkan Akun Dosen ({{ $jumlahTanpaAkun }})
                        </button>
                    </form>
                @endif
                @if (auth()->user()->bisaMengubahMasterData())
                    <a href="{{ route('dosen.create') }}"
                       class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                        Tambah Dosen
                    </a>
                @endif
            </div>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">NIDN</th>
                            <th class="px-5 py-3">Nama</th>
                            <th class="px-5 py-3">Program Studi</th>
                            <th class="px-5 py-3">Jabatan Akademik</th>
                            <th class="px-5 py-3">Pendidikan</th>
                            <th class="px-5 py-3">Status</th>
                            @if (auth()->user()->bisaMengubahMasterData())
                                <th class="px-5 py-3 text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($daftarDosen as $dosen)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3 font-medium text-slate-700">{{ $dosen->nidn }}</td>
                                <td class="px-5 py-3">{{ $dosen->nama }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $dosen->prodi?->nama ?? '-' }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $dosen->jabatan_akademik }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $dosen->pendidikan_terakhir }}</td>
                                <td class="px-5 py-3">
                                    <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $dosen->status === 'aktif' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                                        {{ $dosen->label_status }}
                                    </span>
                                </td>
                                @if (auth()->user()->bisaMengubahMasterData())
                                    <td class="px-5 py-3">
                                        <div class="flex justify-end gap-2">
                                            <a href="{{ route('dosen.edit', $dosen) }}"
                                               class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Ubah</a>
                                            <form method="POST" action="{{ route('dosen.destroy', $dosen) }}"
                                                  onsubmit="return confirm('Hapus dosen {{ $dosen->nama }}? Tindakan ini tidak bisa dibatalkan.');">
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
                                <td colspan="7" class="px-5 py-10 text-center text-slate-500">Data dosen tidak ditemukan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $daftarDosen->links() }}
        </div>
    </div>
@endsection
