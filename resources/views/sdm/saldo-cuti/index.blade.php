@extends('layouts.app')

@section('judul', 'Saldo Cuti')

@section('konten')
    <div class="space-y-4">
        <form method="GET" action="{{ route('sdm.saldo-cuti.index') }}" class="flex flex-wrap items-end gap-2">
            <div>
                <label for="tahun" class="mb-1 block text-xs font-medium text-slate-500">Tahun</label>
                <input id="tahun" name="tahun" type="number" min="2000" max="2100" value="{{ $tahun }}" class="w-28 rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Tampilkan</button>
        </form>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Pegawai</th>
                            <th class="px-5 py-3">Saldo Awal</th>
                            <th class="px-5 py-3">Terpakai</th>
                            <th class="px-5 py-3">Sisa</th>
                            <th class="px-5 py-3">Atur Saldo Awal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($pegawai as $item)
                            @php $saldo = $item->saldoCuti->first(); @endphp
                            <tr>
                                <td class="px-5 py-3">
                                    <p class="font-medium text-slate-800">{{ $item->nama }}</p>
                                    <p class="text-xs text-slate-500">{{ $item->nip }}</p>
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ $saldo?->saldo_awal ?? '-' }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $saldo?->terpakai ?? '-' }}</td>
                                <td class="px-5 py-3 font-medium text-slate-800">{{ $saldo?->sisa ?? '-' }}</td>
                                <td class="px-5 py-3">
                                    <form method="POST" action="{{ route('sdm.saldo-cuti.store') }}" class="flex flex-wrap items-center gap-2">
                                        @csrf
                                        <input type="hidden" name="pegawai_id" value="{{ $item->id }}">
                                        <input type="hidden" name="tahun" value="{{ $tahun }}">
                                        <input type="number" name="saldo_awal" min="0" max="365" required value="{{ old('saldo_awal', $saldo?->saldo_awal ?? 12) }}" class="w-20 rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                                        <button type="submit" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Simpan</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-5 py-10 text-center text-slate-500">Belum ada pegawai.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $pegawai->links() }}
        </div>
    </div>
@endsection
