@extends('layouts.app')

@section('judul', 'Sesi Presensi')

@section('konten')
    <div class="space-y-5">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-indigo-600">
                        {{ $kelas->mataKuliah?->kode }} &middot; Kelas {{ $kelas->kode_kelas }}
                    </p>
                    <h2 class="text-lg font-semibold text-slate-900">Pertemuan {{ $sesi->pertemuan }}</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Status: {{ $sesi->status }} &middot;
                        Batas: {{ $sesi->batas_at?->format('d/m/Y H:i') ?? 'tanpa batas' }}
                    </p>
                    @if (session('kode_sesi'))
                        <p class="mt-2 text-sm text-emerald-700">Kode sesi: <strong>{{ session('kode_sesi') }}</strong></p>
                    @endif
                </div>
                <div class="flex flex-wrap gap-2">
                    @if ($sesi->buka())
                        <form method="POST" action="{{ route('lms.presensi.tutup', $sesi) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
                                Tutup Sesi
                            </button>
                        </form>
                    @endif
                    <a href="{{ route('lms.presensi.index', $kelas) }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali</a>
                </div>
            </div>
        </div>

        <form method="POST" action="{{ route('lms.presensi.simpan', $sesi) }}">
            @csrf
            <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold text-slate-700">NIM</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-700">Nama</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-700">Status</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-700">Jam Hadir</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-700">Tandai</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($mahasiswa as $mhs)
                            @php
                                $row = $absensi->get($mhs->id);
                            @endphp
                            <tr>
                                <td class="px-4 py-3 text-slate-700">{{ $mhs->nim }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $mhs->nama }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $row?->status ?? 'belum hadir' }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $row?->created_at?->format('H:i') ?? '-' }}</td>
                                <td class="px-4 py-3 text-slate-700">
                                    <select name="status[{{ $mhs->id }}]" class="rounded-lg border border-slate-300 px-2 py-1 text-sm">
                                        <option value="">-</option>
                                        <option value="sakit" @selected($row?->status === 'sakit')>Sakit</option>
                                        <option value="izin" @selected($row?->status === 'izin')>Izin</option>
                                        <option value="alfa" @selected($row?->status === 'alfa')>Alfa</option>
                                    </select>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4 flex justify-end">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                    Simpan
                </button>
            </div>
        </form>
    </div>
@endsection
