@extends('layouts.app')

@section('judul', 'Cuti Pegawai')

@section('konten')
    <div class="space-y-4">
        @if ($saldo)
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs uppercase tracking-wide text-slate-500">Saldo Cuti {{ $saldo->tahun }}</p>
                <p class="mt-1 text-2xl font-semibold text-slate-900">{{ $saldo->sisa }} <span class="text-sm font-normal text-slate-500">hari tersisa</span></p>
                <p class="text-xs text-slate-500">Saldo awal {{ $saldo->saldo_awal }} hari, terpakai {{ $saldo->terpakai }} hari.</p>
            </div>
        @endif

        <div class="flex flex-wrap items-end justify-between gap-3">
            <form method="GET" action="{{ route('sdm.cuti.index') }}" class="flex flex-wrap items-end gap-2">
                <div>
                    <label for="status" class="mb-1 block text-xs font-medium text-slate-500">Status</label>
                    <select id="status" name="status" class="w-40 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua</option>
                        @foreach (\App\Models\Cuti::STATUS as $nilai => $label)
                            <option value="{{ $nilai }}" @selected(request('status') === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Tampilkan</button>
            </form>

            @can('create', \App\Models\Cuti::class)
                <a href="{{ route('sdm.cuti.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Ajukan Cuti</a>
            @endcan
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Pegawai</th>
                            <th class="px-5 py-3">Jenis</th>
                            <th class="px-5 py-3">Tanggal</th>
                            <th class="px-5 py-3">Hari</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($cuti as $item)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3">
                                    <p class="font-medium text-slate-800">{{ $item->pegawai?->nama }}</p>
                                    <p class="text-xs text-slate-500">{{ $item->pegawai?->prodi?->nama }}</p>
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->jenisCuti?->nama }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->tanggal_mulai?->format('d/m/Y') }} - {{ $item->tanggal_selesai?->format('d/m/Y') }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->jumlah_hari }}</td>
                                <td class="px-5 py-3">
                                    <span class="rounded-full px-2 py-0.5 text-xs font-semibold
                                        @class([
                                            'bg-amber-100 text-amber-800' => $item->status === 'diajukan',
                                            'bg-sky-100 text-sky-800' => $item->status === 'direkomendasikan',
                                            'bg-emerald-100 text-emerald-800' => $item->status === 'disetujui',
                                            'bg-rose-100 text-rose-800' => $item->status === 'ditolak',
                                        ])">
                                        {{ $item->label_status }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <a href="{{ route('sdm.cuti.show', $item) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-10 text-center text-slate-500">Belum ada pengajuan cuti.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $cuti->links() }}
        </div>
    </div>
@endsection
