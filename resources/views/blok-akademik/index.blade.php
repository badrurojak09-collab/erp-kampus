@extends('layouts.app')

@section('judul', 'Blok Akademik')

@section('konten')
    <div class="space-y-5">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-indigo-600">Sistem Blok Akademik</p>
                    <h2 class="mt-1 text-lg font-semibold text-slate-900">Jadwal KRS per Blok</h2>
                    <p class="text-sm text-slate-500">
                        Mode aktif: <strong>{{ \App\Services\BlokAkademikService::MODE[$mode] ?? $mode }}</strong>.
                        Bila mode tidak aktif atau mahasiswa belum punya blok, sistem memakai kalender proses akademik.
                    </p>
                </div>
                <a href="{{ route('dashboard') }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Dasbor</a>
            </div>
            @if ($blokSaya)
                <div class="mt-4 rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-900">
                    <strong>Blok Anda:</strong> {{ $blokSaya->nama }} ({{ $blokSaya->tahunAkademik?->label }}).
                    Masa KRS: {{ $blokSaya->tanggal_krs_mulai?->locale('id')->translatedFormat('d F Y H:i') ?? '-' }}
                    s.d. {{ $blokSaya->tanggal_krs_selesai?->locale('id')->translatedFormat('d F Y H:i') ?? '-' }}.
                </div>
            @endif
        </div>

        @include('master.partials.kesalahan-validasi')

        @if ($bisaKelola)
            <form method="POST" action="{{ route('blok-akademik.store') }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                @csrf
                <h3 class="text-sm font-semibold text-slate-900">Tambah Blok</h3>
                <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <label for="nama" class="mb-1 block text-xs font-medium text-slate-600">Nama Blok</label>
                        <input id="nama" name="nama" type="text" required maxlength="150" value="{{ old('nama') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="tahun_akademik_id" class="mb-1 block text-xs font-medium text-slate-600">Tahun Akademik</label>
                        <select id="tahun_akademik_id" name="tahun_akademik_id" required class="w-full rounded-lg border border-slate-300 bg-white px-2 py-2 text-sm">
                            @foreach ($tahunAkademik as $tahun)
                                <option value="{{ $tahun->id }}" @selected((int) old('tahun_akademik_id') === $tahun->id)>{{ $tahun->label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="urutan" class="mb-1 block text-xs font-medium text-slate-600">Urutan</label>
                        <input id="urutan" name="urutan" type="number" min="1" max="99" required value="{{ old('urutan', 1) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="tanggal_mulai" class="mb-1 block text-xs font-medium text-slate-600">Tanggal Mulai</label>
                        <input id="tanggal_mulai" name="tanggal_mulai" type="date" value="{{ old('tanggal_mulai') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="tanggal_selesai" class="mb-1 block text-xs font-medium text-slate-600">Tanggal Selesai</label>
                        <input id="tanggal_selesai" name="tanggal_selesai" type="date" value="{{ old('tanggal_selesai') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="tanggal_krs_mulai" class="mb-1 block text-xs font-medium text-slate-600">KRS Mulai</label>
                        <input id="tanggal_krs_mulai" name="tanggal_krs_mulai" type="datetime-local" value="{{ old('tanggal_krs_mulai') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="tanggal_krs_selesai" class="mb-1 block text-xs font-medium text-slate-600">KRS Selesai</label>
                        <input id="tanggal_krs_selesai" name="tanggal_krs_selesai" type="datetime-local" value="{{ old('tanggal_krs_selesai') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="tanggal_nilai_selesai" class="mb-1 block text-xs font-medium text-slate-600">Nilai Selesai</label>
                        <input id="tanggal_nilai_selesai" name="tanggal_nilai_selesai" type="date" value="{{ old('tanggal_nilai_selesai') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
                <button type="submit" class="mt-3 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Simpan Blok</button>
            </form>
        @endif

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-5 py-4">
                <h3 class="text-sm font-semibold text-slate-900">Daftar Blok</h3>
                <form method="GET" action="{{ route('blok-akademik.index') }}" class="flex flex-wrap items-end gap-2">
                    <select name="tahun_akademik_id" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm">
                        <option value="">Semua tahun</option>
                        @foreach ($tahunAkademik as $tahun)
                            <option value="{{ $tahun->id }}" @selected((int) $tahunTerpilih === $tahun->id)>{{ $tahun->label }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="rounded-lg bg-slate-800 px-3 py-1.5 text-xs font-medium text-white hover:bg-slate-700">Filter</button>
                </form>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Blok</th>
                            <th class="px-5 py-3">Tahun Akademik</th>
                            <th class="px-5 py-3">Periode</th>
                            <th class="px-5 py-3">Masa KRS</th>
                            <th class="px-5 py-3">Nilai Selesai</th>
                            <th class="px-5 py-3">Mahasiswa</th>
                            @if ($bisaKelola)
                                <th class="px-5 py-3 text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($daftar as $blok)
                            <tr>
                                <td class="px-5 py-3">
                                    <p class="font-medium text-slate-800">{{ $blok->nama }}</p>
                                    <p class="text-xs text-slate-500">Urutan {{ $blok->urutan }}</p>
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ $blok->tahunAkademik?->label ?? '-' }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $blok->tanggal_mulai?->format('d/m/Y') ?? '-' }} s.d. {{ $blok->tanggal_selesai?->format('d/m/Y') ?? '-' }}</td>
                                <td class="px-5 py-3 text-slate-600">
                                    {{ $blok->tanggal_krs_mulai?->format('d/m/Y H:i') ?? '-' }} s.d. {{ $blok->tanggal_krs_selesai?->format('d/m/Y H:i') ?? '-' }}
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ $blok->tanggal_nilai_selesai?->format('d/m/Y') ?? '-' }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $blok->mahasiswa_count }}</td>
                                @if ($bisaKelola)
                                    <td class="px-5 py-3 text-right">
                                        <form method="POST" action="{{ route('blok-akademik.destroy', $blok) }}" onsubmit="return confirm('Hapus blok {{ $blok->nama }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-50">Hapus</button>
                                        </form>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="{{ $bisaKelola ? 7 : 6 }}" class="px-5 py-8 text-center text-slate-500">Belum ada blok akademik.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
