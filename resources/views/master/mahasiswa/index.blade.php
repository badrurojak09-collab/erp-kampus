@extends('layouts.app')

@section('judul', 'Mahasiswa')

@section('konten')
    <div class="space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <form method="GET" action="{{ route('mahasiswa.index') }}" class="flex flex-wrap items-end gap-2">
                <div>
                    <label for="q" class="mb-1 block text-xs font-medium text-slate-500">Cari</label>
                    <input id="q" type="search" name="q" value="{{ $kataKunci }}" placeholder="NIM, nama, atau email"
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
                <div>
                    <label for="status" class="mb-1 block text-xs font-medium text-slate-500">Status</label>
                    <select id="status" name="status"
                            class="w-40 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                        <option value="">Semua status</option>
                        @foreach (\App\Models\Mahasiswa::STATUS as $nilai => $label)
                            <option value="{{ $nilai }}" @selected($statusTerpilih === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Cari</button>
                @if ($kataKunci || $prodiTerpilih || $statusTerpilih)
                    <a href="{{ route('mahasiswa.index') }}" class="pb-2 text-sm text-slate-600 hover:text-slate-900">Reset</a>
                @endif
            </form>

            <div class="flex flex-wrap gap-2">
                <a href="{{ route('mahasiswa.csv', request()->query()) }}"
                   class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
                    Ekspor CSV
                </a>
                <a href="{{ route('mahasiswa.xlsx', request()->query()) }}"
                   class="rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-2 text-sm font-medium text-emerald-700 hover:bg-emerald-100">
                    Ekspor XLSX
                </a>
                @if (auth()->user()->bisaMengubahMasterData())
                    <a href="{{ route('mahasiswa.create') }}"
                       class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                        Tambah Mahasiswa
                    </a>
                @endif
            </div>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">NIM</th>
                            <th class="px-5 py-3">Nama</th>
                            <th class="px-5 py-3">Program Studi</th>
                            <th class="px-5 py-3">Angkatan</th>
                            <th class="px-5 py-3">L/P</th>
                            <th class="px-5 py-3">Tanggal Lahir</th>
                            <th class="px-5 py-3">Status</th>
                            @if (auth()->user()->bisaMengubahMasterData())
                                <th class="px-5 py-3 text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($daftarMahasiswa as $mahasiswa)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3 font-medium text-slate-700">{{ $mahasiswa->nim }}</td>
                                <td class="px-5 py-3">
                                    <p class="font-medium text-slate-800">{{ $mahasiswa->nama }}</p>
                                    <p class="text-xs text-slate-500">{{ $mahasiswa->email ?? '-' }}</p>
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ $mahasiswa->prodi?->nama ?? '-' }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $mahasiswa->angkatan }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $mahasiswa->jenis_kelamin }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $mahasiswa->tanggal_lahir_indonesia }}</td>
                                <td class="px-5 py-3">
                                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700">{{ $mahasiswa->label_status }}</span>
                                </td>
                                @if (auth()->user()->bisaMengubahMasterData())
                                    <td class="px-5 py-3">
                                        <div class="flex justify-end gap-2">
                                            <a href="{{ route('mahasiswa.edit', $mahasiswa) }}"
                                               class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Ubah</a>
                                            <form method="POST" action="{{ route('mahasiswa.destroy', $mahasiswa) }}"
                                                  onsubmit="return confirm('Hapus mahasiswa {{ $mahasiswa->nama }} ({{ $mahasiswa->nim }})? Tindakan ini tidak bisa dibatalkan.');">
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
                                <td colspan="8" class="px-5 py-10 text-center text-slate-500">Data mahasiswa tidak ditemukan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $daftarMahasiswa->links() }}
        </div>
    </div>
@endsection
