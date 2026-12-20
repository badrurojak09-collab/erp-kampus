@extends('layouts.app')

@section('judul', 'Kelas Kuliah')

@section('konten')
    <div class="space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <form method="GET" action="{{ route('kelas.index') }}" class="flex flex-wrap items-end gap-2">
                <div>
                    <label for="tahun_akademik" class="mb-1 block text-xs font-medium text-slate-500">Tahun Akademik</label>
                    <select id="tahun_akademik" name="tahun_akademik"
                            class="w-56 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                        @foreach ($daftarTahunAkademik as $tahun)
                            <option value="{{ $tahun->id }}" @selected((int) $tahunAkademikId === $tahun->id)>{{ $tahun->label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="q" class="mb-1 block text-xs font-medium text-slate-500">Cari</label>
                    <input id="q" type="search" name="q" value="{{ $kataKunci }}" placeholder="Kode atau nama mata kuliah"
                           class="w-56 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                </div>
                <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Tampilkan</button>
            </form>

            @if (auth()->user()->isAdminAkademik() || auth()->user()->isOperatorProdi())
                <a href="{{ route('kelas.create') }}"
                   class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                    Tambah Kelas
                </a>
            @endif
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Mata Kuliah</th>
                            <th class="px-5 py-3">Kelas</th>
                            <th class="px-5 py-3">Dosen Pengampu</th>
                            <th class="px-5 py-3">Jadwal</th>
                            <th class="px-5 py-3">Ruang</th>
                            <th class="px-5 py-3">Peserta</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($daftarKelas as $kelas)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3">
                                    <p class="font-medium text-slate-800">{{ $kelas->mataKuliah?->nama }}</p>
                                    <p class="text-xs text-slate-500">{{ $kelas->mataKuliah?->kode }} &middot; {{ $kelas->mataKuliah?->sks }} SKS &middot; {{ $kelas->mataKuliah?->prodi?->nama }}</p>
                                </td>
                                <td class="px-5 py-3">
                                    <span class="font-medium text-slate-700">{{ $kelas->kode_kelas }}</span>
                                    <span @class([
                                        'mt-1 block w-fit rounded-full px-2 py-0.5 text-[11px] font-semibold',
                                        'bg-slate-100 text-slate-600' => $kelas->status_nilai === 'draft',
                                        'bg-amber-100 text-amber-800' => $kelas->status_nilai === 'diajukan',
                                        'bg-emerald-100 text-emerald-800' => $kelas->status_nilai === 'disahkan',
                                    ])>{{ $kelas->label_status_nilai }}</span>
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ $kelas->dosen?->nama ?? '-' }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $kelas->jadwal }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $kelas->ruang }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $kelas->pendaftar_count }}/{{ $kelas->kapasitas }}</td>
                                <td class="px-5 py-3">
                                    <div class="flex justify-end gap-2">
                                        <a href="{{ route('kelas.show', $kelas) }}"
                                           class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Lihat</a>
                                        @can('update', $kelas)
                                            <a href="{{ route('kelas.edit', $kelas) }}"
                                               class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Ubah</a>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-10 text-center text-slate-500">Belum ada kelas pada tahun akademik ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $daftarKelas->links() }}
        </div>
    </div>
@endsection
