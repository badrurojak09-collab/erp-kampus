@extends('layouts.app')

@section('judul', 'Revisi Nilai')

@section('konten')
    <div class="space-y-4">
        <form method="GET" action="{{ route('revisi-nilai.index') }}" class="flex flex-wrap items-end gap-2">
            <div>
                <label for="status" class="mb-1 block text-xs font-medium text-slate-500">Status</label>
                <select id="status" name="status" class="w-52 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="">Semua</option>
                    @foreach (\App\Models\RevisiNilai::STATUS as $nilai => $label)
                        <option value="{{ $nilai }}" @selected($statusTerpilih === $nilai)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Tampilkan</button>
        </form>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-5 py-4">
                <h3 class="text-sm font-semibold text-slate-900">Permintaan Revisi Nilai</h3>
                <p class="text-xs text-slate-500">Nilai yang sudah dikunci hanya berubah lewat permintaan revisi. Semua perubahan tercatat di log ini.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Mahasiswa</th>
                            <th class="px-5 py-3">Kelas &amp; Komponen</th>
                            <th class="px-5 py-3">Nilai Lama</th>
                            <th class="px-5 py-3">Nilai Baru</th>
                            <th class="px-5 py-3">Alasan</th>
                            <th class="px-5 py-3">Peminta</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($daftarRevisi as $revisi)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3">
                                    <p class="font-medium text-slate-800">{{ $revisi->nilai?->mahasiswa?->nama ?? '-' }}</p>
                                    <p class="text-xs text-slate-500">{{ $revisi->nilai?->mahasiswa?->nim }}</p>
                                </td>
                                <td class="px-5 py-3 text-slate-600">
                                    {{ $revisi->nilai?->komponenNilai?->kelas?->mataKuliah?->nama ?? '-' }}
                                    <span class="block text-xs">{{ $revisi->nilai?->komponenNilai?->kelas?->kode_kelas }} &middot; {{ $revisi->nilai?->komponenNilai?->nama }}</span>
                                </td>
                                <td class="px-5 py-3 font-semibold text-slate-700">{{ $revisi->nilai_lama }}</td>
                                <td class="px-5 py-3 font-semibold text-indigo-700">{{ $revisi->nilai_baru }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $revisi->alasan }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $revisi->peminta?->name ?? '-' }}</td>
                                <td class="px-5 py-3">
                                    <span @class([
                                        'rounded-full px-2.5 py-1 text-xs font-semibold',
                                        'bg-amber-100 text-amber-800' => $revisi->status === 'diajukan',
                                        'bg-emerald-100 text-emerald-800' => $revisi->status === 'disetujui',
                                        'bg-rose-100 text-rose-800' => $revisi->status === 'ditolak',
                                    ])>{{ $revisi->label_status }}</span>
                                    @if ($revisi->catatan)
                                        <span class="mt-1 block text-xs text-slate-500">{{ $revisi->catatan }}</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-right">
                                    @if ($revisi->status === 'diajukan')
                                        <div class="flex flex-col items-end gap-2">
                                            @can('setujui', $revisi)
                                                <form method="POST" action="{{ route('revisi-nilai.setujui', $revisi) }}">
                                                    @csrf
                                                    <button type="submit" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700">Setujui</button>
                                                </form>
                                            @endcan
                                            @can('tolak', $revisi)
                                                <form method="POST" action="{{ route('revisi-nilai.tolak', $revisi) }}" class="flex flex-col items-end gap-1">
                                                    @csrf
                                                    <input type="text" name="catatan" required minlength="3" maxlength="1000" placeholder="Catatan penolakan"
                                                           class="w-44 rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                                    <button type="submit" class="rounded-lg border border-rose-300 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-50">Tolak</button>
                                                </form>
                                            @endcan
                                        </div>
                                    @else
                                        <span class="text-xs text-slate-500">{{ $revisi->penyetuju?->name ?? '-' }}<br>{{ $revisi->diproses_at?->format('d/m/Y H:i') }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-5 py-10 text-center text-slate-500">Belum ada permintaan revisi nilai.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $daftarRevisi->links() }}
        </div>
    </div>
@endsection
