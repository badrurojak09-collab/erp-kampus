@extends('layouts.app')

@section('judul', 'Anggota Perpustakaan')

@section('konten')
    <div class="space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <form method="GET" action="{{ route('perpustakaan.anggota.index') }}" class="flex flex-wrap items-end gap-2">
                <div>
                    <label for="tipe" class="mb-1 block text-xs font-medium text-slate-500">Tipe Anggota</label>
                    <select id="tipe" name="tipe" class="w-44 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua</option>
                        @foreach (\App\Models\AnggotaPerpustakaan::TIPE as $nilai => $label)
                            <option value="{{ $nilai }}" @selected($tipeTerpilih === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Tampilkan</button>
            </form>

            <div class="flex flex-wrap gap-2">
                <form method="POST" action="{{ route('perpustakaan.anggota.sinkron') }}" onsubmit="return confirm('Tambahkan semua mahasiswa aktif yang belum menjadi anggota perpustakaan?');">
                    @csrf
                    <button type="submit" class="rounded-lg border border-indigo-200 bg-indigo-50 px-4 py-2 text-sm font-medium text-indigo-700 hover:bg-indigo-100">Sinkron Mahasiswa Aktif</button>
                </form>
                <a href="{{ route('perpustakaan.anggota.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Tambah Anggota</a>
            </div>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">No. Anggota</th>
                            <th class="px-5 py-3">Nama</th>
                            <th class="px-5 py-3">Tipe</th>
                            <th class="px-5 py-3">Identitas</th>
                            <th class="px-5 py-3">Pinjaman Aktif</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($anggota as $item)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3 font-mono text-xs text-slate-600">{{ $item->nomor_anggota }}</td>
                                <td class="px-5 py-3 font-medium text-slate-800">{{ $item->nama }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->label_tipe }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->identitas }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->pinjaman_aktif }}</td>
                                <td class="px-5 py-3">
                                    <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $item->aktif ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                                        {{ $item->aktif ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <form method="POST" action="{{ route('perpustakaan.anggota.destroy', $item) }}" onsubmit="return confirm('Hapus anggota ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-50">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-5 py-10 text-center text-slate-500">Belum ada anggota perpustakaan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $anggota->links() }}
        </div>
    </div>
@endsection
