@extends('layouts.app')

@section('judul', 'Nilai Kelas')

@section('konten')
    <div class="space-y-5">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-indigo-600">{{ $kelas->mataKuliah?->kode }} &middot; Kelas {{ $kelas->kode_kelas }}</p>
                    <h2 class="text-lg font-semibold text-slate-900">{{ $kelas->mataKuliah?->nama }}</h2>
                    <p class="text-sm text-slate-500">{{ $kelas->tahunAkademik?->label }} &middot; {{ $kelas->dosen?->nama }}</p>
                    <p class="mt-1 text-xs text-slate-500">Masa input nilai: {{ $masaNilaiTeks }}</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span @class([
                        'rounded-full px-3 py-1 text-xs font-semibold',
                        'bg-slate-100 text-slate-700' => $kelas->status_nilai === 'draft',
                        'bg-amber-100 text-amber-800' => $kelas->status_nilai === 'diajukan',
                        'bg-emerald-100 text-emerald-800' => $kelas->status_nilai === 'disahkan',
                    ])>{{ $kelas->label_status_nilai }}</span>
                    <a href="{{ route('rekap-presensi.kelas', $kelas) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Rekap Presensi</a>
                    <a href="{{ route('kelas.show', $kelas) }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali</a>
                </div>
            </div>

            @if ($terkunci)
                <div class="mt-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    <strong>Nilai terkunci.</strong> Nilai yang sudah disahkan tidak dapat diubah langsung.
                    @if ($mahasiswa->isNotEmpty())
                        Gunakan formulir permintaan revisi nilai di bawah; perubahan dicatat di log audit.
                    @endif
                </div>
            @elseif (! $dalamMasaNilai)
                <div class="mt-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                    <strong>Di luar masa input nilai.</strong> {{ $masaNilaiTeks }}.
                    @if (auth()->user()->isAdminAkademik())
                        Admin akademik dapat membuka paksa dengan mengisi alasan override.
                    @else
                        Nilai tidak dapat diubah di luar masa input nilai.
                    @endif
                </div>
            @endif

            @if ($mahasiswa->isNotEmpty())
                <div class="mt-4 flex flex-wrap gap-2">
                    @if ($kelas->status_nilai === 'draft')
                        <form method="POST" action="{{ route('nilai.ajukan', $kelas) }}"
                              onsubmit="return confirm('Ajukan nilai kelas ini untuk pengesahan?');">
                            @csrf
                            <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                                Ajukan Nilai
                            </button>
                        </form>
                    @endif
                    @if ($bisaSahkan)
                        <form method="POST" action="{{ route('nilai.sahkan', $kelas) }}"
                              onsubmit="return confirm('Sahkan dan kunci nilai kelas ini? Perubahan berikutnya harus lewat revisi nilai.');">
                            @csrf
                            <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
                                Sahkan &amp; Kunci Nilai
                            </button>
                        </form>
                    @endif
                </div>
            @endif
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="text-sm font-semibold text-slate-900">Bobot Komponen Nilai</h3>
                    <p class="text-xs text-slate-500">Total bobot harus 100%. Nilai akhir dihitung otomatis.</p>
                </div>
                @if ($bolehUbah)
                    <button type="submit" form="form-bobot" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
                        Simpan Bobot
                    </button>
                @endif
            </div>

            @error('bobot')
                <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
            @enderror

            @if ($bolehUbah)
                <form id="form-bobot" method="POST" action="{{ route('nilai.komponen', $kelas) }}">
                    @csrf
                    @method('PUT')
                    @if (auth()->user()->isAdminAkademik() && ! $dalamMasaNilai)
                        <div class="mt-3">
                            <label for="alasan_override_bobot" class="mb-1 block text-xs font-medium text-amber-700">Alasan override (wajib di luar masa input nilai)</label>
                            <input id="alasan_override_bobot" name="alasan_override" type="text" maxlength="1000" value="{{ old('alasan_override') }}"
                                   class="w-full rounded-lg border border-amber-300 px-3 py-2 text-sm">
                        </div>
                    @endif
                    <div class="mt-3 grid gap-3 sm:grid-cols-4">
                        @foreach ($komponen as $item)
                            <div>
                                <label for="bobot-{{ $item->id }}" class="mb-1 block text-xs font-medium text-slate-500">{{ $item->nama }} (%)</label>
                                <input id="bobot-{{ $item->id }}" name="bobot[{{ $item->id }}]" type="number" step="0.01" min="0" max="100"
                                       value="{{ old('bobot.'.$item->id, $item->bobot) }}"
                                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                                @error('bobot.'.$item->id) <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>
                        @endforeach
                    </div>
                </form>
            @else
                <div class="mt-3 grid gap-3 sm:grid-cols-4">
                    @foreach ($komponen as $item)
                        <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2">
                            <p class="text-xs text-slate-500">{{ $item->nama }}</p>
                            <p class="text-sm font-semibold text-slate-800">{{ $item->bobot }}%</p>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <form method="POST" action="{{ route('nilai.update', $kelas) }}">
            @csrf
            @method('PUT')

            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h3 class="text-sm font-semibold text-slate-900">Nilai Mahasiswa</h3>
                    <p class="text-xs text-slate-500">Isi nilai 0-100. Kosongkan bila belum ada nilai.</p>
                </div>

                @if ($errors->any())
                    <div class="mx-5 mt-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                        {{ $errors->first() }}
                    </div>
                @endif

                @if ($bolehUbah && auth()->user()->isAdminAkademik() && ! $dalamMasaNilai)
                    <div class="mx-5 mt-4">
                        <label for="alasan_override" class="mb-1 block text-xs font-medium text-amber-700">Alasan override (wajib di luar masa input nilai)</label>
                        <input id="alasan_override" name="alasan_override" type="text" maxlength="1000" value="{{ old('alasan_override') }}"
                               class="w-full rounded-lg border border-amber-300 px-3 py-2 text-sm">
                        @error('alasan_override') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                @endif

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-5 py-3">NIM</th>
                                <th class="px-5 py-3">Nama</th>
                                @foreach ($komponen as $item)
                                    <th class="px-3 py-3">{{ $item->nama }} ({{ $item->bobot }}%)</th>
                                @endforeach
                                <th class="px-5 py-3">Nilai Akhir</th>
                                <th class="px-5 py-3">Huruf</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($mahasiswa as $mhs)
                                <tr>
                                    <td class="px-5 py-3 font-medium text-slate-700">{{ $mhs->nim }}</td>
                                    <td class="px-5 py-3">{{ $mhs->nama }}</td>
                                    @foreach ($komponen as $item)
                                        @php $nilaiItem = $nilai->get($item->id.'-'.$mhs->id); @endphp
                                        <td class="px-3 py-3">
                                            <input type="number" step="0.01" min="0" max="100"
                                                   name="nilai[{{ $item->id }}][{{ $mhs->id }}]"
                                                   value="{{ old('nilai.'.$item->id.'.'.$mhs->id, $nilaiItem?->nilai) }}"
                                                   @disabled(! $bolehUbah)
                                                   class="w-24 rounded-lg border border-slate-300 px-2 py-1.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200 disabled:bg-slate-100">
                                        </td>
                                    @endforeach
                                    <td class="px-5 py-3 font-semibold text-slate-800">{{ $hasil[$mhs->id]['nilai_akhir'] ?? '-' }}</td>
                                    <td class="px-5 py-3">
                                        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">
                                            {{ $hasil[$mhs->id]['huruf'] ?? '-' }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ 4 + $komponen->count() }}" class="px-5 py-10 text-center text-slate-500">
                                        Belum ada mahasiswa dengan KRS disetujui pada kelas ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($mahasiswa->isNotEmpty() && $bolehUbah)
                    <div class="border-t border-slate-200 px-5 py-4">
                        <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
                            Simpan Nilai
                        </button>
                    </div>
                @endif
            </div>
        </form>

        @if ($terkunci && $mahasiswa->isNotEmpty() && $nilai->isNotEmpty())
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h3 class="text-sm font-semibold text-slate-900">Ajukan Revisi Nilai</h3>
                <p class="mb-3 text-xs text-slate-500">Nilai yang sudah terkunci hanya bisa diubah lewat persetujuan admin akademik. Nilai lama dan baru tercatat di log audit.</p>

                @php
                    $petaMhs = $mahasiswa->keyBy('id');
                    $petaKomponen = $komponen->keyBy('id');
                @endphp

                <form method="POST" action="{{ route('nilai.revisi', $kelas) }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5 lg:items-end">
                    @csrf
                    <div class="lg:col-span-2">
                        <label for="nilai_id" class="mb-1 block text-xs font-medium text-slate-500">Nilai</label>
                        <select id="nilai_id" name="nilai_id" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            <option value="">Pilih mahasiswa dan komponen</option>
                            @foreach ($nilai as $n)
                                <option value="{{ $n->id }}" @selected((int) old('nilai_id') === $n->id)>
                                    {{ $petaMhs[$n->mahasiswa_id]->nama ?? '-' }} &middot; {{ $petaKomponen[$n->komponen_nilai_id]->nama ?? '-' }} &middot; sekarang {{ $n->nilai }}
                                </option>
                            @endforeach
                        </select>
                        @error('nilai_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="nilai_baru" class="mb-1 block text-xs font-medium text-slate-500">Nilai Baru</label>
                        <input id="nilai_baru" name="nilai_baru" type="number" step="0.01" min="0" max="100" required value="{{ old('nilai_baru') }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @error('nilai_baru') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="lg:col-span-2">
                        <label for="alasan" class="mb-1 block text-xs font-medium text-slate-500">Alasan Revisi</label>
                        <input id="alasan" name="alasan" type="text" required minlength="5" maxlength="1000" value="{{ old('alasan') }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @error('alasan') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="lg:col-span-5">
                        <button type="submit" class="rounded-lg border border-indigo-300 bg-indigo-50 px-4 py-2 text-sm font-semibold text-indigo-700 hover:bg-indigo-100">
                            Kirim Permintaan Revisi
                        </button>
                    </div>
                </form>

                @if ($daftarRevisi->isNotEmpty())
                    <div class="mt-5 overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th class="px-4 py-2">Mahasiswa</th>
                                    <th class="px-4 py-2">Nilai Lama</th>
                                    <th class="px-4 py-2">Nilai Baru</th>
                                    <th class="px-4 py-2">Alasan</th>
                                    <th class="px-4 py-2">Status</th>
                                    <th class="px-4 py-2">Waktu</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($daftarRevisi as $daftar)
                                    @foreach ($daftar as $revisi)
                                        <tr>
                                            <td class="px-4 py-2">{{ $revisi->nilai?->mahasiswa?->nama ?? '-' }}</td>
                                            <td class="px-4 py-2">{{ $revisi->nilai_lama }}</td>
                                            <td class="px-4 py-2 font-semibold text-indigo-700">{{ $revisi->nilai_baru }}</td>
                                            <td class="px-4 py-2 text-slate-600">{{ $revisi->alasan }}</td>
                                            <td class="px-4 py-2">{{ $revisi->label_status }}</td>
                                            <td class="px-4 py-2 text-xs text-slate-500">{{ $revisi->created_at?->format('d/m/Y H:i') }}</td>
                                        </tr>
                                    @endforeach
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        @endif
    </div>
@endsection
