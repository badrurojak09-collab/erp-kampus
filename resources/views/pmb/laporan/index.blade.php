@extends('layouts.app')

@section('judul', 'Laporan PDDikti')

@section('konten')
    <div class="mb-5 grid gap-4 sm:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs uppercase tracking-wide text-slate-500">Data Mahasiswa</p>
            <p class="mt-1 text-2xl font-bold text-slate-900">{{ $jumlahMahasiswa }}</p>
            <a href="{{ route('pmb.laporan.mahasiswa-csv') }}" class="mt-3 inline-block rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700">
                Unduh CSV Mahasiswa
            </a>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs uppercase tracking-wide text-slate-500">Data Dosen</p>
            <p class="mt-1 text-2xl font-bold text-slate-900">{{ $jumlahDosen }}</p>
            <a href="{{ route('pmb.laporan.dosen-csv') }}" class="mt-3 inline-block rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700">
                Unduh CSV Dosen
            </a>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs uppercase tracking-wide text-slate-500">Data Program Studi</p>
            <p class="mt-1 text-2xl font-bold text-slate-900">{{ $jumlahProdi }}</p>
            <a href="{{ route('pmb.laporan.prodi-csv') }}" class="mt-3 inline-block rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700">
                Unduh CSV Prodi
            </a>
        </div>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-5 text-sm text-slate-600 shadow-sm">
        <h2 class="mb-1 text-base font-semibold text-slate-900">Format Laporan</h2>
        <ul class="list-inside list-disc space-y-1 text-xs">
            <li><span class="font-medium text-slate-700">Mahasiswa:</span> NIM, Nama, Program Studi, Angkatan, Status, Tanggal Masuk.</li>
            <li><span class="font-medium text-slate-700">Dosen:</span> NIDN, Nama, Program Studi, Status.</li>
            <li><span class="font-medium text-slate-700">Prodi:</span> Nama Program Studi, Jenjang, Akreditasi.</li>
        </ul>
        <p class="mt-2 text-xs text-slate-500">Berkas CSV memakai UTF-8 dengan pemisah koma dan dapat dibuka di Excel atau LibreOffice.</p>
    </div>

    <div class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 bg-slate-50 px-5 py-3">
            <h2 class="text-sm font-semibold text-slate-900">Pratinjau Data Program Studi</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-white text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Nama Program Studi</th>
                        <th class="px-5 py-3">Jenjang</th>
                        <th class="px-5 py-3">Akreditasi</th>
                        <th class="px-5 py-3">Mahasiswa</th>
                        <th class="px-5 py-3">Dosen</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($prodi as $p)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3 font-medium text-slate-800">{{ $p->nama }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $p->jenjang }}</td>
                            <td class="px-5 py-3 text-slate-600">
                                {{ $p->akreditasiProdi ? $p->akreditasiProdi->peringkat.' ('.$p->akreditasiProdi->lembaga.')' : '-' }}
                            </td>
                            <td class="px-5 py-3 text-slate-600">{{ $p->mahasiswa_count }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $p->dosen_count }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-slate-500">Belum ada data program studi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
