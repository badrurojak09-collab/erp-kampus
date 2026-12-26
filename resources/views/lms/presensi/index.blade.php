@extends('layouts.app')

@section('judul', 'Presensi Online')

@section('konten')
    <div class="space-y-5">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-indigo-600">
                        {{ $kelas->mataKuliah?->kode }} &middot; Kelas {{ $kelas->kode_kelas }}
                    </p>
                    <h2 class="text-lg font-semibold text-slate-900">Presensi Online</h2>
                </div>
                <a href="{{ route('lms.kelas.show', $kelas) }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali</a>
            </div>

            @if ($bolehUbah)
                <form method="POST" action="{{ route('lms.presensi.buka', $kelas) }}" class="mt-4 flex flex-wrap items-end gap-3 rounded-xl border border-slate-100 bg-slate-50 p-4">
                    @csrf
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Pertemuan</label>
                        <select name="pertemuan" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @foreach ($pertemuanList as $p)
                                <option value="{{ $p['nomor'] }}">Pertemuan {{ $p['nomor'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Durasi (menit, 0 = tanpa batas)</label>
                        <input type="number" name="durasi_menit" min="0" max="1440" value="15"
                               class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                        Buka Sesi
                    </button>
                </form>

                @if (session('kode_sesi'))
                    <div class="mt-3 rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800">
                        Kode sesi: <strong>{{ session('kode_sesi') }}</strong> (berikan ke mahasiswa)
                    </div>
                @endif
            @endif

            @if (! $bolehUbah && auth()->user()->isMahasiswa() && $rekapMahasiswa)
                <div class="mt-4 rounded-xl border border-slate-100 bg-slate-50 p-4 text-sm text-slate-700">
                    Rekap kehadiran Anda: Hadir {{ $rekapMahasiswa['hadir'] }}, Sakit {{ $rekapMahasiswa['sakit'] }},
                    Izin {{ $rekapMahasiswa['izin'] }}, Alfa {{ $rekapMahasiswa['alfa'] }},
                    Persentase {{ $rekapMahasiswa['persentase'] ?? '-' }}%
                </div>
            @endif
        </div>

        @if (auth()->user()->isMahasiswa() && $sesiBuka->isNotEmpty())
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h3 class="text-sm font-semibold text-slate-900">Sesi Sedang Buka</h3>
                <ul class="mt-3 space-y-2">
                    @foreach ($sesiBuka as $sesi)
                        <li class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-100 bg-slate-50 p-3 text-sm">
                            <span>Pertemuan {{ $sesi->pertemuan }} &middot; batas {{ $sesi->batas_at?->format('H:i') ?? 'tanpa batas' }}</span>
                            <a href="{{ route('lms.presensi.masuk.form', $sesi) }}" class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700">
                                Masukkan Kode
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold text-slate-700">Pertemuan</th>
                        <th class="px-4 py-3 text-left font-semibold text-slate-700">Sesi</th>
                        <th class="px-4 py-3 text-left font-semibold text-slate-700">Status</th>
                        <th class="px-4 py-3 text-left font-semibold text-slate-700">Hadir</th>
                        <th class="px-4 py-3 text-left font-semibold text-slate-700">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($pertemuanList as $p)
                        <tr>
                            <td class="px-4 py-3 text-slate-700">{{ $p['nomor'] }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $p['sesi'] ? 'Sesi #'.$p['sesi']->id : 'Belum dibuka' }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $p['sesi']?->status ?? '-' }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $p['hadir'] }}</td>
                            <td class="px-4 py-3 text-slate-700">
                                @if ($bolehUbah && $p['sesi'])
                                    <a href="{{ route('lms.presensi.sesi', $p['sesi']) }}" class="text-indigo-600 hover:text-indigo-800">Detail</a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
