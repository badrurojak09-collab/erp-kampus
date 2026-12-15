@extends('layouts.app')

@section('judul', 'Rekap Honor Bulanan')

@section('konten')
    <div class="space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <form method="GET" action="{{ route('sdm.honor.bulanan') }}" class="flex flex-wrap items-end gap-2">
                <div>
                    <label for="tahun_akademik_id" class="mb-1 block text-xs font-medium text-slate-500">Tahun Akademik</label>
                    <select id="tahun_akademik_id" name="tahun_akademik_id" class="w-56 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        @foreach ($daftarTahun as $tahun)
                            <option value="{{ $tahun->id }}" @selected($tahunAkademik?->id === $tahun->id)>{{ $tahun->label }}</option>
                        @endforeach
                    </select>
                </div>
                @if (auth()->user()->isAdminSdm())
                    <div>
                        <label for="prodi_id" class="mb-1 block text-xs font-medium text-slate-500">Prodi</label>
                        <select id="prodi_id" name="prodi_id" class="w-44 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            <option value="">Semua</option>
                            @foreach ($prodi as $item)
                                <option value="{{ $item->id }}" @selected($prodiId === $item->id)>{{ $item->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Tampilkan</button>
            </form>
            <a href="{{ route('sdm.honor.index', request()->query()) }}" class="text-sm text-slate-600 hover:text-slate-900">Rekap semester</a>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Dosen</th>
                            <th class="px-5 py-3">Prodi</th>
                            <th class="px-5 py-3">Bulan</th>
                            <th class="px-5 py-3">Honor</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($rekapBulanan as $baris)
                            <tr>
                                <td class="px-5 py-3 font-medium text-slate-800">{{ $baris['dosen']->nama }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $baris['dosen']->prodi?->nama }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $baris['bulan'] }}</td>
                                <td class="px-5 py-3 text-slate-800">Rp {{ number_format($baris['honor'], 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-5 py-10 text-center text-slate-500">Belum ada data honor.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
