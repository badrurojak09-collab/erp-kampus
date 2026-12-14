@extends('layouts.app')

@section('judul', 'Persetujuan KRS')

@section('konten')
    <div class="space-y-4">
        <div class="rounded-lg border border-slate-200 bg-white px-5 py-4 text-sm text-slate-600 shadow-sm">
            Daftar KRS berstatus <strong>diajukan</strong>
            @if (auth()->user()->isDosen())
                untuk mahasiswa bimbingan Anda.
            @else
                yang menunggu persetujuan.
            @endif
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Mahasiswa</th>
                            <th class="px-5 py-3">Prodi</th>
                            <th class="px-5 py-3">Tahun Akademik</th>
                            <th class="px-5 py-3">Kelas</th>
                            <th class="px-5 py-3">SKS</th>
                            <th class="px-5 py-3">Diajukan</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($daftarKrs as $krs)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3">
                                    <p class="font-medium text-slate-800">{{ $krs->mahasiswa?->nama }}</p>
                                    <p class="text-xs text-slate-500">{{ $krs->mahasiswa?->nim }}</p>
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ $krs->mahasiswa?->prodi?->nama }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $krs->tahunAkademik?->label }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $krs->items_count }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $krs->items_sum_sks }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $krs->diajukan_at?->locale('id')->translatedFormat('d M Y H:i') }}</td>
                                <td class="px-5 py-3">
                                    <div class="flex justify-end gap-2">
                                        <a href="{{ route('persetujuan-krs.show', $krs) }}"
                                           class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Detail</a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-10 text-center text-slate-500">Tidak ada KRS yang menunggu persetujuan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $daftarKrs->links() }}
        </div>
    </div>
@endsection
