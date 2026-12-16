@extends('layouts.app')

@section('judul', 'AMI')

@section('konten')
    <div class="mb-5 rounded-2xl border border-indigo-200 bg-indigo-50 p-4 text-sm text-indigo-900">
        <p class="font-semibold">Audit Mutu Internal (AMI)</p>
        <p class="mt-1 text-xs text-indigo-800">
            Fondasi modul AMI. Halaman ini menjadi kerangka untuk perencanaan audit, pelaksanaan, temuan, dan tindak lanjut yang terhubung ke akreditasi program studi.
        </p>
    </div>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Kegiatan Audit</p>
            <p class="mt-2 text-3xl font-bold text-indigo-600">{{ number_format($ringkasan['audit'], 0, ',', '.') }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Audit Selesai</p>
            <p class="mt-2 text-3xl font-bold text-emerald-600">{{ number_format($ringkasan['selesai'], 0, ',', '.') }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Program Studi</p>
            <p class="mt-2 text-3xl font-bold text-amber-600">{{ number_format($ringkasan['prodi'], 0, ',', '.') }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Data Akreditasi Prodi</p>
            <p class="mt-2 text-3xl font-bold text-rose-600">{{ number_format($ringkasan['akreditasi'], 0, ',', '.') }}</p>
        </div>
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="text-sm font-semibold text-slate-900">Kegiatan AMI</h2>
            <p class="text-xs text-slate-500">Data terhubung ke program studi dan akreditasi prodi.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Nama Kegiatan</th>
                        <th class="px-5 py-3">Program Studi</th>
                        <th class="px-5 py-3">Akreditasi</th>
                        <th class="px-5 py-3">Tahun</th>
                        <th class="px-5 py-3">Jadwal</th>
                        <th class="px-5 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($audit as $item)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3 font-medium text-slate-800">{{ $item->nama }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $item->prodi?->nama_lengkap ?? 'Institusi' }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $item->akreditasiProdi ? ($item->akreditasiProdi->peringkat.' - '.$item->akreditasiProdi->lembaga) : '-' }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $item->tahun }}</td>
                            <td class="px-5 py-3 text-slate-600">
                                {{ $item->tanggal_mulai?->format('d/m/Y') ?? '-' }}
                                s.d. {{ $item->tanggal_selesai?->format('d/m/Y') ?? '-' }}
                            </td>
                            <td class="px-5 py-3 text-slate-600">{{ $item->label_status }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-8 text-center text-slate-500">Belum ada kegiatan AMI. Kerangka modul sudah siap untuk pengembangan berikutnya.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
