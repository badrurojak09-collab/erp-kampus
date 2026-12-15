@extends('layouts.app')

@section('judul', 'Gelombang PMB')

@section('konten')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <form method="GET" action="{{ route('pmb.gelombang.index') }}" class="flex gap-2">
            <input type="text" name="q" value="{{ $q }}" placeholder="Cari nama gelombang"
                   class="w-56 rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <button type="submit" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Cari</button>
        </form>
        <a href="{{ route('pmb.gelombang.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
            Tambah Gelombang
        </a>
    </div>

    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $errors->first() }}</div>
    @endif

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Nama</th>
                        <th class="px-5 py-3">Tahun</th>
                        <th class="px-5 py-3">Tanggal Buka</th>
                        <th class="px-5 py-3">Tanggal Tutup</th>
                        <th class="px-5 py-3">Kuota Pendaftar</th>
                        <th class="px-5 py-3">Daya Tampung/Prodi</th>
                        <th class="px-5 py-3">Pendaftar</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($gelombang as $item)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3 font-medium text-slate-800">{{ $item->nama }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $item->tahun }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $item->tanggal_buka?->format('d/m/Y') }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $item->tanggal_tutup?->format('d/m/Y') }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $item->kuota }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $item->daya_tampung }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $item->pendaftaran_count }}</td>
                            <td class="px-5 py-3">
                                <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $item->status === 'dibuka' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $item->label_status }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-right">
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('pmb.gelombang.edit', $item) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Ubah</a>
                                    <form method="POST" action="{{ route('pmb.gelombang.destroy', $item) }}" onsubmit="return confirm('Hapus gelombang ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg border border-rose-300 px-3 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-50">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-5 py-8 text-center text-slate-500">Belum ada gelombang pendaftaran.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($gelombang->hasPages())
            <div class="border-t border-slate-100 px-5 py-3">{{ $gelombang->links() }}</div>
        @endif
    </div>
@endsection
