@extends('layouts.app')

@section('judul', 'Nilai LMS')

@section('konten')
    <div class="space-y-5">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-indigo-600">
                        {{ $kelas->mataKuliah?->kode }} &middot; Kelas {{ $kelas->kode_kelas }}
                    </p>
                    <h2 class="text-lg font-semibold text-slate-900">Integrasi Nilai LMS</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Status nilai kelas: {{ $kelas->label_status_nilai ?? $kelas->status_nilai }}
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    @if ($bolehUbah)
                        <a href="{{ route('lms.nilai.rekap.csv', $kelas) }}"
                           class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
                            Ekspor CSV
                        </a>
                        <a href="{{ route('lms.nilai.rekap.xlsx', $kelas) }}"
                           class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
                            Ekspor XLSX
                        </a>
                    @endif
                    <a href="{{ route('lms.kelas.show', $kelas) }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali</a>
                </div>
            </div>

            @if (! $draft)
                <div class="mt-3 rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800">
                    Nilai kelas sudah diajukan/disahkan; pemetaan dan penulisan dinonaktifkan.
                </div>
            @endif
        </div>

        @if ($bolehUbah)
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h3 class="text-sm font-semibold text-slate-900">Pemetaan Komponen</h3>
                <div class="mt-3 space-y-4">
                    @foreach ($komponen as $komp)
                        @php
                            $pm = $pemetaan->get($komp->id);
                        @endphp
                        <div class="rounded-xl border border-slate-100 bg-slate-50 p-4">
                            <p class="font-medium text-slate-900">{{ $komp->nama }} (bobot {{ $komp->bobot }})</p>
                            <p class="mt-1 text-xs text-slate-500">
                                Pemetaan: {{ $pm ? \App\Models\LmsNilaiPemetaan::SUMBER[$pm->sumber] : 'Belum diatur' }}
                            </p>

                            <form method="POST" action="{{ route('lms.nilai.pemetaan.store', [$kelas, $komp]) }}" class="mt-3 grid gap-3 sm:grid-cols-2">
                                @csrf
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-slate-700">Sumber</label>
                                    <select name="sumber" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" @disabled(! $draft)>
                                        @foreach (\App\Models\LmsNilaiPemetaan::SUMBER as $key => $label)
                                            <option value="{{ $key }}" @selected($pm?->sumber === $key)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-slate-700">Tugas (id, pisah koma)</label>
                                    <input type="text" name="tugas_ids_text" value="{{ implode(',', $pm?->tugas_ids ?? []) }}"
                                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" @disabled(! $draft)>
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-slate-700">Kuis (id, pisah koma)</label>
                                    <input type="text" name="kuis_ids_text" value="{{ implode(',', $pm?->kuis_ids ?? []) }}"
                                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" @disabled(! $draft)>
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-slate-700">Bobot tugas (kombinasi)</label>
                                    <input type="number" name="bobot_tugas" min="0" max="100" value="{{ $pm?->bobot_tugas ?? 50 }}"
                                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" @disabled(! $draft)>
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-slate-700">Bobot kuis (kombinasi)</label>
                                    <input type="number" name="bobot_kuis" min="0" max="100" value="{{ $pm?->bobot_kuis ?? 50 }}"
                                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" @disabled(! $draft)>
                                </div>
                                <div class="sm:col-span-2 flex flex-wrap gap-2">
                                    <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 disabled:opacity-50"
                                            @disabled(! $draft)>
                                        Simpan Pemetaan
                                    </button>
                                    @if ($pm)
                                        <a href="{{ route('lms.nilai.pratinjau', [$kelas, $komp]) }}"
                                           class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
                                            Pratinjau
                                        </a>
                                    @endif
                                    @if ($pm)
                                        <form method="POST" action="{{ route('lms.nilai.pemetaan.destroy', [$kelas, $komp]) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-lg border border-rose-200 px-4 py-2 text-sm font-medium text-rose-700 hover:bg-rose-50"
                                                    @disabled(! $draft)>
                                                Hapus Pemetaan
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </form>
                        </div>
                    @endforeach
                </div>
                <p class="mt-3 text-xs text-slate-500">
                    Isi id tugas/kuis (pisah koma) sesuai daftar di halaman kelas.
                </p>
            </div>
        @endif

        @if ($bolehUbah)
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h3 class="text-sm font-semibold text-slate-900">Rekap Aktivitas LMS per Mahasiswa</h3>
                <div class="mt-3 overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-3 py-2 text-left font-semibold text-slate-700">NIM</th>
                                <th class="px-3 py-2 text-left font-semibold text-slate-700">Nama</th>
                                <th class="px-3 py-2 text-left font-semibold text-slate-700">Materi</th>
                                <th class="px-3 py-2 text-left font-semibold text-slate-700">Tugas</th>
                                <th class="px-3 py-2 text-left font-semibold text-slate-700">Rata Tugas</th>
                                <th class="px-3 py-2 text-left font-semibold text-slate-700">Kuis</th>
                                <th class="px-3 py-2 text-left font-semibold text-slate-700">Kuis Terbaik</th>
                                <th class="px-3 py-2 text-left font-semibold text-slate-700">Balasan</th>
                                <th class="px-3 py-2 text-left font-semibold text-slate-700">Hadir</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($rekapAktivitas as $row)
                                <tr>
                                    <td class="px-3 py-2 text-slate-700">{{ $row['mahasiswa']->nim }}</td>
                                    <td class="px-3 py-2 text-slate-700">{{ $row['mahasiswa']->nama }}</td>
                                    <td class="px-3 py-2 text-slate-700">{{ $row['materi_dibaca'] }}/{{ $row['total_materi'] }}</td>
                                    <td class="px-3 py-2 text-slate-700">{{ $row['tugas_dikumpulkan'] }}/{{ $row['total_tugas'] }}</td>
                                    <td class="px-3 py-2 text-slate-700">{{ $row['rata_tugas'] }}</td>
                                    <td class="px-3 py-2 text-slate-700">{{ $row['kuis_dikerjakan'] }}/{{ $row['total_kuis'] }}</td>
                                    <td class="px-3 py-2 text-slate-700">{{ $row['kuis_terbaik'] }}</td>
                                    <td class="px-3 py-2 text-slate-700">{{ $row['balasan_forum'] }}</td>
                                    <td class="px-3 py-2 text-slate-700">{{ $row['kehadiran'] }}%</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        @if (auth()->user()->isMahasiswa() && $nilaiLms)
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h3 class="text-sm font-semibold text-slate-900">Nilai Aktivitas LMS Anda</h3>
                <div class="mt-3 grid gap-3 sm:grid-cols-3">
                    <div class="rounded-xl border border-slate-100 bg-slate-50 p-3 text-sm">
                        <p class="text-slate-500">Rata-rata Tugas</p>
                        <p class="text-lg font-semibold text-slate-900">{{ $nilaiLms['rata_tugas'] }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-100 bg-slate-50 p-3 text-sm">
                        <p class="text-slate-500">Kuis Terbaik</p>
                        <p class="text-lg font-semibold text-slate-900">{{ $nilaiLms['kuis_terbaik'] }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-100 bg-slate-50 p-3 text-sm">
                        <p class="text-slate-500">Kehadiran</p>
                        <p class="text-lg font-semibold text-slate-900">{{ $nilaiLms['kehadiran'] }}%</p>
                    </div>
                </div>
            </div>
        @endif
    </div>
@endsection
