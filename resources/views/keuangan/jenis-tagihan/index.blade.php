@extends('layouts.app')

@section('judul', 'Jenis Tagihan')

@section('konten')
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-slate-600">Kategori biaya dan aturan denda keterlambatan.</p>
            @if (auth()->user()->isAdminKeuangan())
                <a href="{{ route('keuangan.jenis-tagihan.create') }}"
                   class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                    Tambah Jenis
                </a>
            @endif
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Kode</th>
                            <th class="px-5 py-3">Nama</th>
                            <th class="px-5 py-3">Kategori</th>
                            <th class="px-5 py-3">Denda</th>
                            <th class="px-5 py-3">Tarif</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($jenis as $item)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3 font-medium text-slate-700">{{ $item->kode }}</td>
                                <td class="px-5 py-3">{{ $item->nama }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->label_kategori }}</td>
                                <td class="px-5 py-3 text-slate-600">
                                    @if ((float) $item->denda_nominal > 0)
                                        Rp {{ number_format((float) $item->denda_nominal, 0, ',', '.') }}
                                    @elseif ((float) $item->denda_persen > 0)
                                        {{ number_format((float) $item->denda_persen, 2, ',', '.') }}%
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->tarif_count }} baris</td>
                                <td class="px-5 py-3">
                                    <div class="flex justify-end gap-2">
                                        @if (auth()->user()->isAdminKeuangan())
                                            <a href="{{ route('keuangan.tarif.index', ['jenis_tagihan_id' => $item->id]) }}"
                                               class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Tarif</a>
                                            <a href="{{ route('keuangan.jenis-tagihan.edit', $item) }}"
                                               class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Ubah</a>
                                            <form method="POST" action="{{ route('keuangan.jenis-tagihan.destroy', $item) }}"
                                                  onsubmit="return confirm('Hapus jenis tagihan {{ $item->nama }}?');">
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
                                <td colspan="6" class="px-5 py-10 text-center text-slate-500">Belum ada jenis tagihan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $jenis->links() }}
        </div>
    </div>
@endsection
