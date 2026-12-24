@extends('layouts.app')

@section('judul', 'Mahasiswa Pindahan')

@section('konten')
    <div class="space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <form method="GET" action="{{ route('pindahan.index') }}" class="flex flex-wrap items-end gap-2">
                <div>
                    <label for="status" class="mb-1 block text-xs font-medium text-slate-500">Status</label>
                    <select id="status" name="status" class="w-48 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua</option>
                        @foreach (\App\Models\MahasiswaPindahan::STATUS as $nilai => $label)
                            <option value="{{ $nilai }}" @selected($statusTerpilih === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="q" class="mb-1 block text-xs font-medium text-slate-500">Cari</label>
                    <input id="q" name="q" type="text" value="{{ $kataKunci }}" placeholder="Nama, NIM asal, atau kampus"
                           class="w-64 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                </div>
                <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Tampilkan</button>
                @if (filled($statusTerpilih) || filled($kataKunci))
                    <a href="{{ route('pindahan.index') }}" class="px-2 py-2 text-sm text-slate-600 hover:text-slate-900">Reset</a>
                @endif
            </form>

            @can('create', \App\Models\MahasiswaPindahan::class)
                <a href="{{ route('pindahan.create') }}"
                   class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                    Tambah Pengajuan
                </a>
            @endcan
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[860px] text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Calon Mahasiswa</th>
                            <th class="px-5 py-3">Asal Perguruan Tinggi</th>
                            <th class="px-5 py-3">Prodi Tujuan</th>
                            <th class="px-5 py-3">Tahun Akademik</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($daftarPindahan as $pindahan)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3">
                                    <p class="font-medium text-slate-800">{{ $pindahan->nama }}</p>
                                    <p class="text-xs text-slate-500">{{ $pindahan->email }} &middot; NIK {{ $pindahan->nik }}</p>
                                </td>
                                <td class="px-5 py-3">
                                    <p class="text-slate-700">{{ $pindahan->perguruan_tinggi_asal }}</p>
                                    <p class="text-xs text-slate-500">{{ $pindahan->prodi_asal }} &middot; NIM {{ $pindahan->nim_asal }}</p>
                                </td>
                                <td class="px-5 py-3">
                                    <p class="text-slate-700">{{ $pindahan->prodi?->nama ?? '-' }}</p>
                                    <p class="text-xs text-slate-500">Angkatan {{ $pindahan->angkatan }}</p>
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ $pindahan->tahunAkademik?->label ?? '-' }}</td>
                                <td class="px-5 py-3">
                                    <span @class([
                                        'inline-block rounded-full px-2.5 py-1 text-xs font-semibold',
                                        'bg-slate-100 text-slate-700' => $pindahan->status === 'draft',
                                        'bg-amber-100 text-amber-800' => $pindahan->status === 'menunggu',
                                        'bg-sky-100 text-sky-800' => $pindahan->status === 'diverifikasi',
                                        'bg-emerald-100 text-emerald-800' => $pindahan->status === 'disetujui',
                                        'bg-rose-100 text-rose-800' => $pindahan->status === 'ditolak',
                                    ])>{{ $pindahan->label_status }}</span>
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <div class="flex flex-wrap justify-end gap-2">
                                        <a href="{{ route('pindahan.show', $pindahan) }}"
                                           class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Detail</a>
                                        @can('update', $pindahan)
                                            <a href="{{ route('pindahan.edit', $pindahan) }}"
                                               class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Edit</a>
                                        @endcan
                                        @if ($pindahan->status === 'ditolak')
                                            @can('ajukan', $pindahan)
                                                <form method="POST" action="{{ route('pindahan.ajukan', $pindahan) }}">
                                                    @csrf
                                                    <button type="submit"
                                                            class="rounded-lg bg-amber-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-amber-800">Ajukan Ulang</button>
                                                </form>
                                            @endcan
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-10 text-center text-slate-500">Belum ada pengajuan mahasiswa pindahan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $daftarPindahan->links() }}
        </div>
    </div>
@endsection
