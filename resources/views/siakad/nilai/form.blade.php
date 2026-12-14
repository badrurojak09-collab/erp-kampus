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
                </div>
                <a href="{{ route('kelas.show', $kelas) }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali</a>
            </div>
        </div>

        <form method="POST" action="{{ route('nilai.komponen', $kelas) }}"
              class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            @csrf
            @method('PUT')

            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="text-sm font-semibold text-slate-900">Bobot Komponen Nilai</h3>
                    <p class="text-xs text-slate-500">Total bobot harus 100%. Nilai akhir dihitung otomatis.</p>
                </div>
                <button type="submit" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
                    Simpan Bobot
                </button>
            </div>

            @error('bobot')
                <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
            @enderror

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
                                                   class="w-24 rounded-lg border border-slate-300 px-2 py-1.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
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

                @if ($mahasiswa->isNotEmpty())
                    <div class="border-t border-slate-200 px-5 py-4">
                        <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
                            Simpan Nilai
                        </button>
                    </div>
                @endif
            </div>
        </form>
    </div>
@endsection
