@extends('layouts.app')

@section('judul', 'Jabatan')

@section('konten')
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-slate-600">Satu pegawai hanya punya satu jabatan utama.</p>
            <a href="{{ route('sdm.jabatan.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Tambah Jabatan</a>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Nama Jabatan</th>
                        <th class="px-5 py-3">Keterangan</th>
                        <th class="px-5 py-3">Pegawai</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($jabatan as $item)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3 font-medium text-slate-700">{{ $item->nama }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $item->keterangan ?? '-' }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $item->pegawai_count }}</td>
                            <td class="px-5 py-3">
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('sdm.jabatan.edit', $item) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Ubah</a>
                                    <form method="POST" action="{{ route('sdm.jabatan.destroy', $item) }}" onsubmit="return confirm('Hapus jabatan ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-50">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-5 py-10 text-center text-slate-500">Belum ada jabatan.</td></tr>
                    @endforelse
                </tbody>
            </table>
            </div>
            {{ $jabatan->links() }}
        </div>
    </div>
@endsection
