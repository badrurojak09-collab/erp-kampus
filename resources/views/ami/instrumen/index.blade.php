@extends('layouts.app')

@section('judul', 'Instrumen Checklist AMI')

@section('konten')
    <div class="space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <form method="GET" action="{{ route('ami.instrumen.index') }}" class="flex flex-wrap items-end gap-2">
                <div>
                    <label for="periode_id" class="mb-1 block text-xs font-medium text-slate-500">Periode</label>
                    <select id="periode_id" name="periode_id" class="w-48 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua</option>
                        @foreach ($periode as $item)
                            <option value="{{ $item->id }}" @selected((string) $filter['periode_id'] === (string) $item->id)>{{ $item->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="standar_id" class="mb-1 block text-xs font-medium text-slate-500">Standar</label>
                    <select id="standar_id" name="standar_id" class="w-48 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua</option>
                        @foreach ($standar as $item)
                            <option value="{{ $item->id }}" @selected((string) $filter['standar_id'] === (string) $item->id)>{{ $item->kode }} - {{ $item->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="unit_kerja_id" class="mb-1 block text-xs font-medium text-slate-500">Unit</label>
                    <select id="unit_kerja_id" name="unit_kerja_id" class="w-44 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua</option>
                        @foreach ($unitKerja as $item)
                            <option value="{{ $item->id }}" @selected((string) $filter['unit_kerja_id'] === (string) $item->id)>{{ $item->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="jawaban" class="mb-1 block text-xs font-medium text-slate-500">Jawaban</label>
                    <select id="jawaban" name="jawaban" class="w-40 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua</option>
                        @foreach (\App\Models\AmiInstrumen::opsiJawaban() as $nilai => $label)
                            <option value="{{ $nilai }}" @selected($filter['jawaban'] === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Tampilkan</button>
            </form>
            @if ($bisaKelola)
                <a href="{{ route('ami.instrumen.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Tambah Butir Instrumen</a>
            @endif
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-5 py-4">
                <h2 class="text-sm font-semibold text-slate-900">Rekap Skor Kesesuaian per Unit</h2>
                <p class="text-xs text-slate-500">Sesuai = 1, sebagian sesuai = 0,5, tidak sesuai = 0. Tidak berlaku tidak dihitung.</p>
            </div>
            <div class="grid gap-3 p-5 sm:grid-cols-2 xl:grid-cols-4">
                @forelse ($rekap as $baris)
                    <div class="rounded-xl border border-slate-200 p-4">
                        <p class="truncate text-sm font-semibold text-slate-800">{{ $baris['label'] }}</p>
                        <p class="mt-1 text-2xl font-bold {{ $baris['skor'] >= 80 ? 'text-emerald-600' : ($baris['skor'] >= 60 ? 'text-amber-600' : 'text-rose-600') }}">{{ number_format($baris['skor'], 1, ',', '.') }}%</p>
                        <p class="text-xs text-slate-500">{{ $baris['terisi'] }} dari {{ $baris['jumlah'] }} butir dinilai</p>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">Belum ada data instrumen pada filter ini.</p>
                @endforelse
            </div>
        </div>

        <div class="poles-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="tabel-kartu min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Periode</th>
                            <th class="px-5 py-3">Standar / Indikator</th>
                            <th class="px-5 py-3">Unit / Prodi</th>
                            <th class="px-5 py-3">Pertanyaan</th>
                            <th class="px-5 py-3 text-right">Bobot</th>
                            <th class="px-5 py-3">Jawaban</th>
                            @if ($bisaKelola)
                                <th class="px-5 py-3 text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($instrumen as $item)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3 text-slate-600" data-label="Periode">{{ $item->periode?->nama ?? '-' }}</td>
                                <td class="px-5 py-3 text-slate-600" data-label="Standar / Indikator">
                                    {{ $item->standar?->kode }} - {{ $item->standar?->nama }}
                                    @if ($item->indikator)<span class="block text-xs text-slate-500">{{ \Illuminate\Support\Str::limit($item->indikator->pernyataan, 60) }}</span>@endif
                                </td>
                                <td class="px-5 py-3 text-slate-600" data-label="Unit / Prodi">{{ $item->unitKerja?->nama ?? $item->prodi?->nama_lengkap ?? 'Umum' }}</td>
                                <td class="tabel-kartu-judul px-5 py-3 text-slate-700">
                                    {{ $item->pertanyaan }}
                                    @if ($item->dasar_hukum)<span class="mt-1 block text-xs font-medium text-slate-500">Rujukan: {{ $item->dasar_hukum }}</span>@endif
                                    @if ($item->temuan)<span class="mt-1 block text-xs font-medium text-rose-700">Temuan: {{ $item->temuan }}</span>@endif
                                </td>
                                <td class="px-5 py-3 text-right text-slate-600" data-label="Bobot">{{ number_format((float) $item->bobot, 2, ',', '.') }}</td>
                                <td class="px-5 py-3" data-label="Jawaban">
                                    <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $item->jawaban === 'sesuai' ? 'bg-emerald-100 text-emerald-800' : ($item->jawaban === 'sebagian' ? 'bg-amber-100 text-amber-800' : ($item->jawaban === 'tidak_sesuai' ? 'bg-rose-100 text-rose-800' : 'bg-slate-100 text-slate-600')) }}">{{ $item->label_jawaban }}</span>
                                </td>
                                @if ($bisaKelola)
                                    <td class="px-5 py-3 text-right" data-label="Aksi">
                                        <div class="flex justify-end gap-2">
                                            <a href="{{ route('ami.instrumen.edit', $item) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Ubah</a>
                                            <form method="POST" action="{{ route('ami.instrumen.destroy', $item) }}" onsubmit="return confirm('Hapus butir instrumen ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="rounded-lg border border-rose-300 px-3 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-50">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="{{ $bisaKelola ? 7 : 6 }}" class="px-5 py-8 text-center text-slate-500">Belum ada butir instrumen.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
