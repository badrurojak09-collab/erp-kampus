@extends('layouts.app')

@section('judul', 'Tarif Tagihan')

@section('konten')
    <div class="space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <form method="GET" action="{{ route('keuangan.tarif.index') }}" class="flex flex-wrap items-end gap-2">
                <div>
                    <label for="jenis_tagihan_id" class="mb-1 block text-xs font-medium text-slate-500">Jenis Tagihan</label>
                    <select id="jenis_tagihan_id" name="jenis_tagihan_id"
                            class="w-52 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua</option>
                        @foreach ($jenisTagihan as $item)
                            <option value="{{ $item->id }}" @selected(($filter['jenis_tagihan_id'] ?? null) == $item->id)>{{ $item->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="prodi_id" class="mb-1 block text-xs font-medium text-slate-500">Program Studi</label>
                    <select id="prodi_id" name="prodi_id"
                            class="w-52 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua</option>
                        @foreach ($prodi as $item)
                            <option value="{{ $item->id }}" @selected(($filter['prodi_id'] ?? null) == $item->id)>{{ $item->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Tampilkan</button>
            </form>

            @if (auth()->user()->isAdminKeuangan())
                <a href="{{ route('keuangan.tarif.create') }}"
                   class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                    Tambah Tarif
                </a>
            @endif
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Jenis</th>
                            <th class="px-5 py-3">Prodi</th>
                            <th class="px-5 py-3">Angkatan</th>
                            <th class="px-5 py-3">Khusus Mahasiswa</th>
                            <th class="px-5 py-3">Nominal</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($tarif as $item)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3 font-medium text-slate-700">{{ $item->jenisTagihan?->nama }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->prodi?->nama ?? 'Semua prodi' }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->angkatan ?? 'Semua' }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->mahasiswa?->nama ?? '-' }}</td>
                                <td class="px-5 py-3 font-medium text-slate-800">Rp {{ number_format((float) $item->nominal, 0, ',', '.') }}</td>
                                <td class="px-5 py-3">
                                    <div class="flex justify-end gap-2">
                                        @if (auth()->user()->isAdminKeuangan())
                                            <a href="{{ route('keuangan.tarif.edit', $item) }}"
                                               class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Ubah</a>
                                            <form method="POST" action="{{ route('keuangan.tarif.destroy', $item) }}"
                                                  onsubmit="return confirm('Hapus tarif ini?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-50">Hapus</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-10 text-center text-slate-500">Belum ada tarif.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $tarif->links() }}
        </div>
    </div>
@endsection
