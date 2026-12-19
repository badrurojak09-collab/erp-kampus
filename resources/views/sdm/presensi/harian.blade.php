@extends('layouts.app')

@section('judul', 'Presensi Harian')

@section('konten')
    <div class="space-y-4">
        <form method="GET" action="{{ route('sdm.presensi.harian') }}" class="flex flex-wrap items-end gap-2">
            <div>
                <label for="tanggal" class="mb-1 block text-xs font-medium text-slate-500">Tanggal</label>
                <input id="tanggal" name="tanggal" type="date" value="{{ $tanggal }}" max="{{ now()->toDateString() }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Tampilkan</button>
            <a href="{{ route('sdm.presensi.index') }}" class="text-sm text-slate-600 hover:text-slate-900">Rekap bulanan</a>
        </form>

        <form method="POST" action="{{ route('sdm.presensi.simpan-harian') }}" class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            @csrf
            <input type="hidden" name="tanggal" value="{{ $tanggal }}">

            @include('master.partials.kesalahan-validasi')

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-2">Pegawai</th>
                            <th class="px-4 py-2">Status</th>
                            <th class="px-4 py-2">Jam Masuk</th>
                            <th class="px-4 py-2">Jam Pulang</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($pegawai as $index => $item)
                            @php $lama = $tersimpan->get($item->id); @endphp
                            <tr>
                                <td class="px-4 py-2">
                                    <p class="font-medium text-slate-800">{{ $item->nama }}</p>
                                    <p class="text-xs text-slate-500">{{ $item->unitKerja?->nama }}</p>
                                    <input type="hidden" name="presensi[{{ $index }}][pegawai_id]" value="{{ $item->id }}">
                                </td>
                                <td class="px-4 py-2">
                                    <select name="presensi[{{ $index }}][status]" class="w-36 rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-sm">
                                        @foreach (\App\Models\PresensiPegawai::STATUS as $nilai => $label)
                                            <option value="{{ $nilai }}" @selected(($lama->status ?? 'hadir') === $nilai)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="px-4 py-2">
                                    <input type="time" name="presensi[{{ $index }}][jam_masuk]" value="{{ $lama->jam_masuk_singkat ?? '08:00' }}" class="rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                                </td>
                                <td class="px-4 py-2">
                                    <input type="time" name="presensi[{{ $index }}][jam_pulang]" value="{{ $lama->jam_pulang_singkat ?? '16:00' }}" class="rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Simpan Presensi</button>
            </div>
        </form>
    </div>
@endsection
