@extends('layouts.app')

@section('judul', 'Status Akreditasi Program Studi')

@section('konten')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 class="text-base font-semibold text-slate-900">Daftar Program Studi</h2>
            <p class="text-xs text-slate-500">Status akreditasi terbaru setiap program studi dan jumlah riwayatnya.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('akreditasi.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Riwayat &amp; Akreditasi</a>
            <a href="{{ route('akreditasi.institusi.edit') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Akreditasi Institusi</a>
        </div>
    </div>

    <div class="mb-5 rounded-2xl border border-slate-200 bg-white p-4 text-sm shadow-sm">
        <p class="text-xs text-slate-500">Akreditasi Institusi</p>
        <p class="mt-1 font-semibold text-slate-900">{{ $institusi->peringkat ?? '-' }} &middot; {{ $institusi->lembaga ?? '-' }}</p>
        <span class="mt-1 inline-block rounded-full px-2 py-0.5 text-xs font-semibold {{ $institusi->kelas_peringatan }}">{{ $institusi->label_peringatan }}</span>
        @if ($institusi->masa_berlaku_akhir)
            <span class="ml-1 text-xs text-slate-500">s.d. {{ $institusi->masa_berlaku_akhir->format('d/m/Y') }}</span>
        @endif
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Program Studi</th>
                        <th class="px-5 py-3">Jenjang</th>
                        <th class="px-5 py-3">Peringkat</th>
                        <th class="px-5 py-3">Lembaga</th>
                        <th class="px-5 py-3">Masa Berlaku</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Riwayat</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($prodi as $item)
                        @php $akreditasi = $item->akreditasiTerbaru; @endphp
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3 font-medium text-slate-800">{{ $item->nama }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $item->jenjang }}</td>
                            <td class="px-5 py-3 text-slate-700">{{ $akreditasi?->peringkat ?? '-' }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $akreditasi?->lembaga ?? '-' }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $akreditasi?->masa_berlaku_akhir?->format('d/m/Y') ?? '-' }}</td>
                            <td class="px-5 py-3">
                                @if ($akreditasi)
                                    <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $akreditasi->kelas_peringatan }}">{{ $akreditasi->label_peringatan }}</span>
                                @else
                                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-600">Belum Ada Data</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-right text-slate-600">{{ $item->jumlah_riwayat }}</td>
                            <td class="px-5 py-3 text-right">
                                <a href="{{ route('akreditasi.prodi.show', $item) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-5 py-8 text-center text-slate-500">Belum ada program studi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
