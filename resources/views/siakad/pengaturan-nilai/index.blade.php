@extends('layouts.app')

@section('judul', 'Pengaturan Nilai')

@section('konten')
    <div class="max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="mb-6">
            <h2 class="text-base font-semibold text-slate-900">Batas Nilai dan Bobot IP</h2>
            <p class="text-sm text-slate-500">
                Huruf mutu ditentukan dari nilai akhir. Bobot IP dipakai untuk menghitung IPS dan IPK.
                Huruf dengan bobot 0 dianggap tidak lulus.
            </p>
        </div>

        <form method="POST" action="{{ route('pengaturan-nilai.update') }}" class="space-y-4">
            @csrf
            @method('PUT')

            @include('master.partials.kesalahan-validasi')

            <div class="overflow-hidden rounded-xl border border-slate-200">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Huruf</th>
                            <th class="px-4 py-3">Batas Bawah (0-100)</th>
                            <th class="px-4 py-3">Bobot IP (0-4)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($daftarBatas as $batas)
                            <tr>
                                <td class="px-4 py-3 font-semibold text-slate-800">{{ $batas->huruf }}</td>
                                <td class="px-4 py-3">
                                    <input type="number" step="0.01" min="0" max="100" name="batas[{{ $batas->huruf }}]"
                                           value="{{ old('batas.'.$batas->huruf, $batas->batas_bawah) }}" required
                                           class="w-32 rounded-lg border border-slate-300 px-3 py-1.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                                    @error('batas.'.$batas->huruf) <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                                </td>
                                <td class="px-4 py-3">
                                    <input type="number" step="0.01" min="0" max="4" name="bobot[{{ $batas->huruf }}]"
                                           value="{{ old('bobot.'.$batas->huruf, $batas->bobot_ipk) }}" required
                                           class="w-28 rounded-lg border border-slate-300 px-3 py-1.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                                    @error('bobot.'.$batas->huruf) <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                </div>
            </div>

            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                <h3 class="text-sm font-semibold text-slate-900">Syarat Kehadiran</h3>
                <p class="mt-1 text-xs text-slate-500">
                    Persentase kehadiran minimal untuk menandai syarat ujian. Dipakai di rekap presensi dan halaman KRS.
                    Ujian tidak diblokir otomatis; hanya ditandai.
                </p>
                <div class="mt-3 max-w-xs">
                    <label for="kehadiran_minimal" class="mb-1 block text-xs font-medium text-slate-600">Kehadiran Minimal (%)</label>
                    <input id="kehadiran_minimal" name="kehadiran_minimal" type="number" step="0.01" min="0" max="100"
                           value="{{ old('kehadiran_minimal', $kehadiranMinimal) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @error('kehadiran_minimal') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
                Simpan Pengaturan
            </button>
        </form>
    </div>
@endsection
