@extends('layouts.app')

@section('judul', 'Cuti Akademik')

@section('konten')
    <div class="space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <form method="GET" action="{{ route('cuti-akademik.index') }}" class="flex flex-wrap items-end gap-2">
                <div>
                    <label for="status" class="mb-1 block text-xs font-medium text-slate-500">Status</label>
                    <select id="status" name="status" class="w-44 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua</option>
                        @foreach (\App\Models\CutiAkademik::STATUS as $nilai => $label)
                            <option value="{{ $nilai }}" @selected($statusTerpilih === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Tampilkan</button>
            </form>

            @can('create', \App\Models\CutiAkademik::class)
                <a href="{{ route('cuti-akademik.create') }}"
                   class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                    Ajukan Cuti Akademik
                </a>
            @endcan
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Mahasiswa</th>
                            <th class="px-5 py-3">Tahun Akademik</th>
                            <th class="px-5 py-3">Periode</th>
                            <th class="px-5 py-3">Alasan</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($daftarCuti as $cuti)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3">
                                    <p class="font-medium text-slate-800">{{ $cuti->mahasiswa?->nama }}</p>
                                    <p class="text-xs text-slate-500">{{ $cuti->mahasiswa?->nim }} &middot; {{ $cuti->mahasiswa?->prodi?->nama }}</p>
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ $cuti->tahunAkademik?->label }}</td>
                                <td class="px-5 py-3 text-slate-600">
                                    {{ $cuti->tanggal_mulai?->format('d/m/Y') }} s.d. {{ $cuti->tanggal_selesai?->format('d/m/Y') }}
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ \Illuminate\Support\Str::limit($cuti->alasan, 60) }}</td>
                                <td class="px-5 py-3">
                                    <span @class([
                                        'rounded-full px-2.5 py-1 text-xs font-semibold',
                                        'bg-slate-100 text-slate-700' => $cuti->status === 'diajukan',
                                        'bg-emerald-100 text-emerald-800' => $cuti->status === 'disetujui',
                                        'bg-rose-100 text-rose-800' => in_array($cuti->status, ['ditolak', 'dibatalkan'], true),
                                        'bg-sky-100 text-sky-800' => $cuti->status === 'selesai',
                                    ])>{{ $cuti->label_status }}</span>
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <a href="{{ route('cuti-akademik.show', $cuti) }}"
                                       class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-10 text-center text-slate-500">Belum ada pengajuan cuti akademik.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $daftarCuti->links() }}
        </div>
    </div>
@endsection
