@extends('layouts.app')

@section('judul', auth()->user()->isMahasiswa() ? 'Kuitansi Saya' : 'Kuitansi')

@section('konten')
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Nomor</th>
                        <th class="px-5 py-3">Tanggal</th>
                        <th class="px-5 py-3">Mahasiswa</th>
                        <th class="px-5 py-3">Tagihan</th>
                        <th class="px-5 py-3">Nominal</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($kuitansi as $item)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3 font-mono text-xs text-slate-700">{{ $item->nomor }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $item->tanggal?->format('d/m/Y') }}</td>
                            <td class="px-5 py-3">
                                <p class="font-medium text-slate-800">{{ $item->pembayaran?->tagihan?->mahasiswa?->nama }}</p>
                                <p class="text-xs text-slate-500">{{ $item->pembayaran?->tagihan?->mahasiswa?->nim }}</p>
                            </td>
                            <td class="px-5 py-3 text-slate-600">{{ $item->pembayaran?->tagihan?->jenisTagihan?->nama }}</td>
                            <td class="px-5 py-3 font-medium text-slate-800">Rp {{ number_format((float) $item->pembayaran?->nominal, 0, ',', '.') }}</td>
                            <td class="px-5 py-3">
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('keuangan.kuitansi.show', $item) }}"
                                       class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Lihat</a>
                                    <a href="{{ route('keuangan.kuitansi.cetak', $item) }}"
                                       class="rounded-lg border border-indigo-200 px-3 py-1.5 text-xs font-medium text-indigo-700 hover:bg-indigo-50">Cetak</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-slate-500">Belum ada kuitansi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $kuitansi->links() }}
    </div>
@endsection
