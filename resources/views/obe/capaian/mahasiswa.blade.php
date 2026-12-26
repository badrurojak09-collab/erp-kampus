@extends('layouts.app')

@section('judul', 'Capaian OBE Saya')

@section('konten')
    <div class="space-y-5">
        <div class="poles-card poles-card-pad">
            <h2 class="poles-heading-md">Capaian OBE Saya</h2>
            <p class="mt-1 text-sm poles-body">Ringkasan ketercapaian CPL berdasarkan nilai CPMK.</p>

            <div class="mt-5 overflow-x-auto">
                <table class="tabel-kartu min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold text-slate-700">CPL</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-700">Kategori</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-700">Nilai</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-700">Skala</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($capaian as $row)
                            <tr>
                                <td class="px-4 py-3 font-medium text-slate-900">{{ $row['cpl']->kode }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ str_replace('_', ' ', $row['cpl']->kategori) }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $row['nilai'] ?? '-' }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $row['skala'] ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-6 text-center text-sm text-slate-500">
                                    Belum ada data capaian.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
