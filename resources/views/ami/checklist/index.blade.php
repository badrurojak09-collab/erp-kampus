@extends('layouts.app')

@section('judul', 'Checklist AMI')

@section('konten')
    <div class="space-y-4">
        @if (session('sukses'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('sukses') }}</div>
        @endif
        @if (session('gagal'))
            <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ session('gagal') }}</div>
        @endif

        <div class="flex flex-wrap items-end justify-between gap-3">
            <form method="GET" action="{{ route('ami.checklist.index') }}" class="flex flex-wrap items-end gap-2">
                <div>
                    <label for="periode_id" class="mb-1 block text-xs font-medium text-slate-500">Periode AMI</label>
                    <select id="periode_id" name="periode_id" class="w-56 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua</option>
                        <option value="bank" @selected($filter['periode_id'] === 'bank')>Bank checklist (tanpa periode)</option>
                        @foreach ($periode as $item)
                            <option value="{{ $item->id }}" @selected($filter['periode_id'] === (string) $item->id)>{{ $item->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="q" class="mb-1 block text-xs font-medium text-slate-500">Cari</label>
                    <input id="q" name="q" type="search" value="{{ $filter['q'] }}" placeholder="Pertanyaan" class="w-48 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Tampilkan</button>
            </form>
            @if ($bisaKelola)
                <a href="{{ route('ami.checklist.create', $filter['periode_id'] !== '' ? ['periode_id' => $filter['periode_id']] : []) }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Tambah Butir</a>
            @endif
        </div>

        <div class="poles-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="tabel-kartu min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Urutan</th>
                            <th class="px-5 py-3">Periode</th>
                            <th class="px-5 py-3">Standar</th>
                            <th class="px-5 py-3">Pertanyaan</th>
                            <th class="px-5 py-3">Jenis Jawaban</th>
                            <th class="px-5 py-3 text-right">Bobot</th>
                            <th class="px-5 py-3">Bukti</th>
                            <th class="px-5 py-3">Status</th>
                            @if ($bisaKelola)
                                <th class="px-5 py-3 text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($butir as $item)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3 text-slate-500" data-label="Urutan">{{ $item->urutan }}</td>
                                <td class="px-5 py-3 text-slate-600" data-label="Periode">{{ $item->periode?->nama ?? 'Bank checklist' }}</td>
                                <td class="px-5 py-3 text-slate-600" data-label="Standar">
                                    {{ $item->standar?->kode ?? '-' }}
                                    @if ($item->indikator)<span class="block text-xs text-slate-500">{{ $item->indikator->kode }}</span>@endif
                                </td>
                                <td class="tabel-kartu-judul px-5 py-3 text-slate-800">
                                    {{ $item->kode ? $item->kode.' - ' : '' }}{{ $item->pertanyaan }}
                                    @if ($item->dasar_hukum)<span class="mt-1 block text-xs font-medium text-slate-500">Rujukan: {{ $item->dasar_hukum }}</span>@endif
                                </td>
                                <td class="px-5 py-3 text-slate-600" data-label="Jenis Jawaban">
                                    {{ $item->label_jenis_jawaban }}
                                    @if ($item->jenis_jawaban === 'pilihan' && $item->jawabanMaster)
                                        <span class="block text-xs text-slate-500">Contoh: {{ $item->jawabanMaster->nama }}</span>
                                    @elseif ($item->jenis_jawaban === 'skala')
                                        <span class="block text-xs text-slate-500">{{ $item->skala_min ?? 1 }} - {{ $item->skala_max ?? 5 }}</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-right text-slate-600" data-label="Bobot">{{ number_format((float) $item->bobot, 2, ',', '.') }}</td>
                                <td class="px-5 py-3 text-slate-600" data-label="Bukti">{{ $item->wajib_bukti ? 'Wajib' : 'Opsional' }}</td>
                                <td class="px-5 py-3" data-label="Status">
                                    <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $item->is_aktif ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">{{ $item->is_aktif ? 'Aktif' : 'Nonaktif' }}</span>
                                </td>
                                @if ($bisaKelola)
                                    <td class="px-5 py-3 text-right" data-label="Aksi">
                                        <div class="flex justify-end gap-2">
                                            <a href="{{ route('ami.checklist.edit', $item) }}" class="text-xs font-medium text-indigo-700 hover:underline">Ubah</a>
                                            <form method="POST" action="{{ route('ami.checklist.destroy', $item) }}" onsubmit="return confirm('Hapus butir checklist ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-xs font-medium text-rose-700 hover:underline">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="{{ $bisaKelola ? 9 : 8 }}" class="px-5 py-8 text-center text-slate-500">Belum ada butir checklist.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if ($bisaKelola)
            <div class="grid gap-4 lg:grid-cols-2">
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h3 class="text-sm font-semibold text-slate-900">Salin Butir Antar Periode</h3>
                    <p class="mt-1 text-xs text-slate-500">Salin butir checklist dari bank atau periode lain. Butir yang sudah ada (pertanyaan sama) dilewati.</p>
                    <form method="POST" action="{{ route('ami.checklist.salin') }}" class="mt-3 grid gap-3 sm:grid-cols-2">
                        @csrf
                        <div>
                            <label for="dari_periode_id" class="mb-1 block text-xs font-medium text-slate-500">Dari</label>
                            <select id="dari_periode_id" name="dari_periode_id" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                <option value="bank">Bank checklist (tanpa periode)</option>
                                @foreach ($periode as $p)
                                    <option value="{{ $p->id }}">{{ $p->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="ke_periode_id" class="mb-1 block text-xs font-medium text-slate-500">Ke periode</label>
                            <select id="ke_periode_id" name="ke_periode_id" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                <option value="">- Pilih periode tujuan -</option>
                                @foreach ($periode as $p)
                                    <option value="{{ $p->id }}">{{ $p->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Salin Checklist</button>
                        </div>
                    </form>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h3 class="text-sm font-semibold text-slate-900">Ambil dari Templat Checklist</h3>
                    <p class="mt-1 text-xs text-slate-500">Muat butir dari templat checklist ke bank atau periode AMI.</p>
                    <form method="POST" action="{{ route('ami.checklist.dari-templat') }}" class="mt-3 grid gap-3 sm:grid-cols-2">
                        @csrf
                        <div>
                            <label for="templat_id" class="mb-1 block text-xs font-medium text-slate-500">Templat</label>
                            <select id="templat_id" name="templat_id" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                <option value="">- Pilih templat -</option>
                                @foreach ($templatChecklist as $t)
                                    <option value="{{ $t->id }}">{{ $t->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="ke_periode_id_templat" class="mb-1 block text-xs font-medium text-slate-500">Ke periode (opsional)</label>
                            <select id="ke_periode_id_templat" name="ke_periode_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                <option value="">Bank checklist</option>
                                @foreach ($periode as $p)
                                    <option value="{{ $p->id }}">{{ $p->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <button type="submit" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Muat dari Templat</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>
@endsection
