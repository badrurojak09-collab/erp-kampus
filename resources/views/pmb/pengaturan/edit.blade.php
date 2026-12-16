@extends('layouts.app')

@section('judul', 'Pengaturan PMB')

@section('konten')
    <div class="mb-5 max-w-4xl">
        @include('pmb.partials.tautan-publik', ['idUnik' => 'pengaturan'])
    </div>

    <div class="max-w-4xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <form method="POST" action="{{ route('pmb.pengaturan.update') }}" class="space-y-5">
            @csrf
            @method('PUT')

            @include('master.partials.kesalahan-validasi')

            <div>
                <h2 class="text-base font-semibold text-slate-900">Bobot Skor Seleksi</h2>
                <p class="mb-3 text-xs text-slate-500">Jumlah bobot rapor dan bobot tes harus 100. Skor akhir = skor rapor x bobot rapor% + skor tes x bobot tes%.</p>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="bobot_rapor" class="mb-1 block text-sm font-medium text-slate-700">Bobot Rapor (%)</label>
                        <input id="bobot_rapor" name="bobot_rapor" type="number" min="0" max="100" step="0.01" required value="{{ old('bobot_rapor', $pengaturan->bobot_rapor) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="bobot_tes" class="mb-1 block text-sm font-medium text-slate-700">Bobot Tes (%)</label>
                        <input id="bobot_tes" name="bobot_tes" type="number" min="0" max="100" step="0.01" required value="{{ old('bobot_tes', $pengaturan->bobot_tes) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
                <p class="mt-2 text-xs text-slate-500">Cadangan otomatis: {{ $pengaturan->persen_cadangan ?? $cadanganPersen }}% dari daya tampung per prodi, minimal 1 orang.</p>
            </div>

            <div class="border-t border-slate-100 pt-4">
                <h2 class="text-base font-semibold text-slate-900">Kuota Pendaftar &amp; Daya Tampung</h2>
                <p class="mb-3 text-xs text-slate-500">
                    Mode <strong>Standar</strong> menghitung daya tampung prodi dari jumlah dosen aktif x rasio dosen:mahasiswa.
                    Kuota pendaftar = daya tampung + cadangan (persen cadangan). Mode <strong>Manual/Fleksibel</strong> memakai
                    isian gelombang dan override di bawah. Override per prodi selalu dipakai bila diisi.
                </p>

                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <label for="mode_kuota" class="mb-1 block text-sm font-medium text-slate-700">Mode Kuota</label>
                        <select id="mode_kuota" name="mode_kuota" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            @foreach ($modeKuota as $nilai => $label)
                                <option value="{{ $nilai }}" @selected(old('mode_kuota', $pengaturan->mode_kuota ?? 'standar') === $nilai)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="rasio_dosen_mahasiswa" class="mb-1 block text-sm font-medium text-slate-700">Rasio Dosen : Mahasiswa</label>
                        <input id="rasio_dosen_mahasiswa" name="rasio_dosen_mahasiswa" type="number" min="1" max="100" required value="{{ old('rasio_dosen_mahasiswa', $pengaturan->rasio_dosen_mahasiswa ?? config('pmb.rasio_dosen_mahasiswa', 30)) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <p class="mt-1 text-xs text-slate-500">1 dosen aktif : N mahasiswa (default 30).</p>
                    </div>
                    <div>
                        <label for="persen_cadangan" class="mb-1 block text-sm font-medium text-slate-700">Cadangan (%)</label>
                        <input id="persen_cadangan" name="persen_cadangan" type="number" min="0" max="100" required value="{{ old('persen_cadangan', $pengaturan->persen_cadangan ?? config('pmb.cadangan_persen', 20)) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <p class="mt-1 text-xs text-slate-500">Default 20% antara kuota pendaftar dan daya tampung lulus.</p>
                    </div>
                </div>

                <div class="mt-4 overflow-hidden rounded-xl border border-slate-200">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th class="px-3 py-2">Program Studi</th>
                                    <th class="px-3 py-2">Dosen Aktif</th>
                                    <th class="px-3 py-2">Standar Daya Tampung</th>
                                    <th class="px-3 py-2">Standar Kuota</th>
                                    <th class="px-3 py-2">Override Daya Tampung</th>
                                    <th class="px-3 py-2">Override Kuota</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse ($prodiKuota as $baris)
                                    @php
                                        $prodi = $baris['prodi'];
                                        $standar = $baris['standar'];
                                        $override = $baris['override'];
                                    @endphp
                                    <tr>
                                        <td class="px-3 py-2 font-medium text-slate-800">{{ $prodi->nama_lengkap }}</td>
                                        <td class="px-3 py-2 text-slate-600">{{ $standar['dosen'] }}</td>
                                        <td class="px-3 py-2 text-slate-600">{{ $standar['daya_tampung'] }}</td>
                                        <td class="px-3 py-2 text-slate-600">{{ $standar['kuota'] }}</td>
                                        <td class="px-3 py-2">
                                            <input type="number" min="1" max="10000" name="kuota_prodi[{{ $prodi->id }}][daya_tampung]"
                                                   value="{{ old('kuota_prodi.'.$prodi->id.'.daya_tampung', $override?->daya_tampung) }}"
                                                   placeholder="Otomatis" aria-label="Override daya tampung {{ $prodi->nama }}"
                                                   class="w-28 rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                                        </td>
                                        <td class="px-3 py-2">
                                            <input type="number" min="1" max="10000" name="kuota_prodi[{{ $prodi->id }}][kuota]"
                                                   value="{{ old('kuota_prodi.'.$prodi->id.'.kuota', $override?->kuota) }}"
                                                   placeholder="Otomatis" aria-label="Override kuota {{ $prodi->nama }}"
                                                   class="w-28 rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="px-3 py-5 text-center text-slate-500">Belum ada program studi.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                <p class="mt-2 text-xs text-slate-500">Kosongkan override untuk memakai nilai standar atau nilai gelombang. Nilai gelombang dapat diatur di menu Gelombang PMB.</p>
            </div>

            <div class="border-t border-slate-100 pt-4">
                <h2 class="text-base font-semibold text-slate-900">Daftar Ulang</h2>
                <p class="mb-3 text-xs text-slate-500">Calon yang lulus wajib konfirmasi daftar ulang dalam periode ini. Calon yang tidak konfirmasi sampai tanggal selesai ditandai gugur.</p>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="daftar_ulang_mulai" class="mb-1 block text-sm font-medium text-slate-700">Tanggal Mulai</label>
                        <input id="daftar_ulang_mulai" name="daftar_ulang_mulai" type="date" value="{{ old('daftar_ulang_mulai', $pengaturan->daftar_ulang_mulai?->toDateString()) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="daftar_ulang_selesai" class="mb-1 block text-sm font-medium text-slate-700">Tanggal Selesai</label>
                        <input id="daftar_ulang_selesai" name="daftar_ulang_selesai" type="date" value="{{ old('daftar_ulang_selesai', $pengaturan->daftar_ulang_selesai?->toDateString()) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="biaya_daftar_ulang" class="mb-1 block text-sm font-medium text-slate-700">Biaya Daftar Ulang (Rp)</label>
                        <input id="biaya_daftar_ulang" name="biaya_daftar_ulang" type="number" min="0" step="1000" required value="{{ old('biaya_daftar_ulang', $pengaturan->biaya_daftar_ulang) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
            </div>

            <div class="flex justify-end pt-2">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Simpan Pengaturan</button>
            </div>
        </form>
    </div>
@endsection
