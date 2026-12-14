@extends('layouts.app')

@section('judul', 'Dasbor')

@section('konten')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-base font-semibold text-slate-900">Ringkasan Akademik</h2>
            <p class="text-sm text-slate-500">Selamat datang, {{ auth()->user()->name }}.</p>
        </div>

        @if ($tahunAkademikAktif)
            <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-800">
                Tahun akademik aktif: {{ $tahunAkademikAktif->label }}
            </span>
        @else
            <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800">
                Belum ada tahun akademik aktif
            </span>
        @endif
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['judul' => 'Mahasiswa Aktif', 'nilai' => $statistik['mahasiswa_aktif'], 'warna' => 'text-indigo-600'],
            ['judul' => 'Dosen Aktif', 'nilai' => $statistik['dosen'], 'warna' => 'text-emerald-600'],
            ['judul' => 'Program Studi', 'nilai' => $statistik['prodi'], 'warna' => 'text-amber-600'],
            ['judul' => 'Mata Kuliah', 'nilai' => $statistik['mata_kuliah'], 'warna' => 'text-rose-600'],
        ] as $kartu)
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-sm text-slate-500">{{ $kartu['judul'] }}</p>
                <p class="mt-2 text-3xl font-bold {{ $kartu['warna'] }}">{{ number_format($kartu['nilai'], 0, ',', '.') }}</p>
            </div>
        @endforeach
    </div>

    <div class="mt-6 rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
            <h3 class="text-sm font-semibold text-slate-900">5 Mahasiswa Terbaru</h3>
            @if (auth()->user()->bisaMelihatMasterData())
                <a href="{{ route('mahasiswa.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">Lihat semua</a>
            @endif
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3">NIM</th>
                        <th class="px-5 py-3">Nama</th>
                        <th class="px-5 py-3">Program Studi</th>
                        <th class="px-5 py-3">Angkatan</th>
                        <th class="px-5 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($mahasiswaTerbaru as $mahasiswa)
                        <tr>
                            <td class="px-5 py-3 font-medium text-slate-700">{{ $mahasiswa->nim }}</td>
                            <td class="px-5 py-3">{{ $mahasiswa->nama }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $mahasiswa->prodi?->nama ?? '-' }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $mahasiswa->angkatan }}</td>
                            <td class="px-5 py-3">
                                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700">
                                    {{ $mahasiswa->label_status }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-slate-500">Belum ada data mahasiswa.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
