@extends('layouts.app')

@section('judul', 'Pemantauan KRS')

@section('konten')
    <div class="space-y-4">
        <form method="GET" action="{{ route('pemantauan-krs.index') }}" class="flex flex-wrap items-end gap-2">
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
                <label for="status" class="mb-1 block text-xs font-medium text-slate-500">Status</label>
                <select id="status" name="status"
                        class="w-40 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                    <option value="">Semua status</option>
                    @foreach ($pilihanStatus as $nilai => $label)
                        <option value="{{ $nilai }}" @selected($statusTerpilih === $nilai)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="q" class="mb-1 block text-xs font-medium text-slate-500">Cari mahasiswa</label>
                <input id="q" type="search" name="q" value="{{ $kataKunci }}" placeholder="Nama atau NIM"
                       class="w-56 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
            </div>
            <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Tampilkan</button>
        </form>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Mahasiswa</th>
                            <th class="px-5 py-3">Prodi</th>
                            <th class="px-5 py-3">Semester</th>
                            <th class="px-5 py-3">Kelas</th>
                            <th class="px-5 py-3">SKS</th>
                            <th class="px-5 py-3">Status</th>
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
                                <td class="px-5 py-3">
                                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700">{{ $krs->label_status }}</span>
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <a href="{{ route('pemantauan-krs.show', $krs) }}"
                                       class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-10 text-center text-slate-500">Belum ada data KRS.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $daftarKrs->links() }}
        </div>
    </div>
@endsection
