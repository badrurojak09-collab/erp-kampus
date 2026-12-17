@extends('layouts.app')

@section('judul', 'Jenis Cuti')

@section('konten')
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-slate-600">Jenis dengan saldo akan memotong saldo cuti saat disetujui.</p>
            <a href="{{ route('sdm.jenis-cuti.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Tambah Jenis</a>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Kode</th>
                        <th class="px-5 py-3">Nama</th>
                        <th class="px-5 py-3">Potong Saldo</th>
                        <th class="px-5 py-3">Pengajuan</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($jenis as $item)
                        <tr>
                            <td class="px-5 py-3 font-medium text-slate-700">{{ $item->kode }}</td>
                            <td class="px-5 py-3">{{ $item->nama }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $item->butuh_saldo ? 'Ya' : 'Tidak' }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $item->cuti_count }}</td>
                            <td class="px-5 py-3">
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('sdm.jenis-cuti.edit', $item) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Ubah</a>
                                    <form method="POST" action="{{ route('sdm.jenis-cuti.destroy', $item) }}" onsubmit="return confirm('Hapus jenis cuti ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-50">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-10 text-center text-slate-500">Belum ada jenis cuti.</td></tr>
                    @endforelse
                </tbody>
            </table>
            </div>
            {{ $jenis->links() }}
        </div>
    </div>
@endsection
