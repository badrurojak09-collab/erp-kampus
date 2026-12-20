@extends('layouts.app')

@section('judul', 'Skripsi / Tugas Akhir')

@section('konten')
    <div class="space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <form method="GET" action="{{ route('skripsi.index') }}" class="flex flex-wrap items-end gap-2">
                <div>
                    <label for="q" class="mb-1 block text-xs font-medium text-slate-500">Cari</label>
                    <input id="q" name="q" type="text" value="{{ $kataKunci }}" placeholder="Nama, NIM, atau judul"
                           class="w-52 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="status" class="mb-1 block text-xs font-medium text-slate-500">Status</label>
                    <select id="status" name="status" class="w-44 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua</option>
                        @foreach (\App\Models\Skripsi::STATUS as $nilai => $label)
                            <option value="{{ $nilai }}" @selected((string) $statusTerpilih === (string) $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="tahun_akademik_id" class="mb-1 block text-xs font-medium text-slate-500">Tahun Akademik</label>
                    <select id="tahun_akademik_id" name="tahun_akademik_id" class="w-52 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua</option>
                        @foreach ($tahunAkademik as $tahun)
                            <option value="{{ $tahun->id }}" @selected((string) $tahunTerpilih === (string) $tahun->id)>{{ $tahun->label }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Tampilkan</button>
            </form>

            @can('create', \App\Models\Skripsi::class)
                <a href="{{ route('skripsi.create') }}"
                   class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                    Ajukan Judul Skripsi
                </a>
            @endcan
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Mahasiswa</th>
                            <th class="px-5 py-3">Judul</th>
                            <th class="px-5 py-3">Tahun</th>
                            <th class="px-5 py-3">Pembimbing</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($daftar as $item)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3">
                                    <p class="font-medium text-slate-800">{{ $item->mahasiswa?->nama }}</p>
                                    <p class="text-xs text-slate-500">{{ $item->mahasiswa?->nim }} &middot; {{ $item->mahasiswa?->prodi?->nama }}</p>
                                </td>
                                <td class="px-5 py-3 text-slate-700">
                                    <p class="max-w-md">{{ \Illuminate\Support\Str::limit($item->judul, 90) }}</p>
                                    @if ($item->bidang)
                                        <p class="text-xs text-slate-500">{{ $item->bidang }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->tahunAkademik?->label ?? '-' }}</td>
                                <td class="px-5 py-3 text-slate-600">
                                    {{ $item->pembimbing1?->nama ?? '-' }}
                                    @if ($item->pembimbing2)
                                        <span class="block text-xs text-slate-500">{{ $item->pembimbing2->nama }}</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    <span @class([
                                        'rounded-full px-2.5 py-1 text-xs font-semibold',
                                        'bg-slate-100 text-slate-700' => in_array($item->status, ['diajukan', 'disetujui_judul'], true),
                                        'bg-sky-100 text-sky-800' => in_array($item->status, ['bimbingan', 'siap_sidang', 'sidang'], true),
                                        'bg-amber-100 text-amber-800' => $item->status === 'revisi',
                                        'bg-emerald-100 text-emerald-800' => $item->status === 'selesai',
                                        'bg-rose-100 text-rose-800' => $item->status === 'ditolak',
                                    ])>{{ $item->label_status }}</span>
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <a href="{{ route('skripsi.show', $item) }}"
                                       class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-10 text-center text-slate-500">Belum ada data skripsi.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $daftar->links() }}
        </div>
    </div>
@endsection
