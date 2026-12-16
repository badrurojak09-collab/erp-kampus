@extends('layouts.app')

@section('judul', 'Data Pegawai')

@section('konten')
    <div class="space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <form method="GET" action="{{ route('sdm.pegawai.index') }}" class="flex flex-wrap items-end gap-2">
                <div>
                    <label for="q" class="mb-1 block text-xs font-medium text-slate-500">Cari</label>
                    <input id="q" name="q" type="search" value="{{ $filter['q'] }}" placeholder="NIP atau nama" class="w-44 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="unit_kerja_id" class="mb-1 block text-xs font-medium text-slate-500">Unit Kerja</label>
                    <select id="unit_kerja_id" name="unit_kerja_id" class="w-48 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua</option>
                        @foreach ($unitKerja as $item)
                            <option value="{{ $item->id }}" @selected((int) $filter['unit_kerja_id'] === $item->id)>{{ $item->nama }}</option>
                        @endforeach
                    </select>
                </div>
                @if (! auth()->user()->isOperatorProdi())
                    <div>
                        <label for="prodi_id" class="mb-1 block text-xs font-medium text-slate-500">Prodi</label>
                        <select id="prodi_id" name="prodi_id" class="w-44 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            <option value="">Semua</option>
                            @foreach ($prodi as $item)
                                <option value="{{ $item->id }}" @selected((int) $filter['prodi_id'] === $item->id)>{{ $item->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div>
                    <label for="status" class="mb-1 block text-xs font-medium text-slate-500">Status</label>
                    <select id="status" name="status" class="w-36 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua</option>
                        @foreach (\App\Models\Pegawai::STATUS_KEPEGAWAIAN as $nilai => $label)
                            <option value="{{ $nilai }}" @selected($filter['status'] === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Tampilkan</button>
            </form>

            <div class="flex flex-wrap gap-2">
                @if (auth()->user()->isAdminSdm() || auth()->user()->isOperatorProdi())
                    <a href="{{ route('sdm.pegawai.csv', request()->query()) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Ekspor CSV</a>
                    <a href="{{ route('sdm.pegawai.xlsx', request()->query()) }}" class="rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-2 text-sm font-medium text-emerald-700 hover:bg-emerald-100">Ekspor XLSX</a>
                @endif
                @if (auth()->user()->isAdminSdm())
                    <form method="POST" action="{{ route('sdm.dosen.sinkron-akun') }}" onsubmit="return confirm('Buat akun untuk semua dosen aktif yang belum punya akun?');">
                        @csrf
                        <button type="submit" class="rounded-lg border border-indigo-200 bg-indigo-50 px-4 py-2 text-sm font-medium text-indigo-700 hover:bg-indigo-100">Sinkronkan Akun Dosen</button>
                    </form>
                    <a href="{{ route('sdm.pegawai.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Tambah Pegawai</a>
                @endif
            </div>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">NIP / NIDN</th>
                            <th class="px-5 py-3">Nama</th>
                            <th class="px-5 py-3">Unit</th>
                            <th class="px-5 py-3">Jabatan</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3">Masuk</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($pegawai as $item)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3 font-mono text-xs text-slate-600">{{ $item->nip }}</td>
                                <td class="px-5 py-3">
                                    <p class="font-medium text-slate-800">{{ $item->nama }}</p>
                                    <p class="text-xs text-slate-500">{{ $item->dosen ? 'Dosen' : 'Tenaga Kependidikan' }} &middot; {{ $item->prodi?->nama ?? '-' }}</p>
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->unitKerja?->nama ?? '-' }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->jabatan?->nama ?? '-' }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->label_status_kepegawaian }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->tanggal_masuk?->format('d/m/Y') }}</td>
                                <td class="px-5 py-3">
                                    <div class="flex justify-end gap-2">
                                        <a href="{{ route('sdm.pegawai.show', $item) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Detail</a>
                                        @if (auth()->user()->isAdminSdm())
                                            <a href="{{ route('sdm.pegawai.edit', $item) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Ubah</a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-5 py-10 text-center text-slate-500">Belum ada pegawai pada filter ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $pegawai->links() }}
        </div>
    </div>
@endsection
