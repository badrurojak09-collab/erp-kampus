@extends('layouts.app')

@section('judul', 'Templat Mutu')

@section('konten')
    <div class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Templat Siap Pakai</h2>
                <p class="text-xs text-slate-500">Muat templat mengikuti aturan terbaru tanpa mengubah kode. Data yang sudah ada tidak ditimpa.</p>
            </div>
            @if ($bisaKelola)
                <a href="{{ route('spmi.templat.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Tambah Templat Manual</a>
            @endif
        </div>

        @if (session('sukses'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('sukses') }}</div>
        @endif
        @if (session('gagal'))
            <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ session('gagal') }}</div>
        @endif

        <div class="grid gap-4 lg:grid-cols-2">
            @forelse ($templat as $item)
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-indigo-600">{{ $item->label_jenis }} @if ($item->is_bawaan) &middot; Bawaan @endif</p>
                            <h3 class="mt-1 text-base font-semibold text-slate-900">{{ $item->nama }}</h3>
                            <p class="mt-1 text-xs text-slate-500">
                                Versi {{ $item->versi ?? '-' }} &middot; Berlaku {{ $item->tanggal_berlaku?->format('d/m/Y') ?? '-' }} &middot; Sumber: {{ $item->sumber ?? '-' }}
                            </p>
                        </div>
                        @if ($bisaKelola)
                            <form method="POST" action="{{ route('spmi.templat.destroy', $item) }}" onsubmit="return confirm('Hapus templat ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-xs font-medium text-rose-700 hover:underline">Hapus</button>
                            </form>
                        @endif
                    </div>

                    @if ($item->catatan_aturan)
                        <p class="mt-3 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-900">{{ $item->catatan_aturan }}</p>
                    @endif

                    @php
                        $data = $item->data ?? [];
                        $jumlah = match ($item->jenis) {
                            'standar' => count($data['standar'] ?? []),
                            'checklist' => count($data['butir'] ?? []),
                            'borang' => count($data['borang'] ?? []),
                            'master' => count($data['items'] ?? []),
                            default => 0,
                        };
                    @endphp
                    <p class="mt-3 text-xs text-slate-500">Isi templat: {{ $jumlah }} item.</p>

                    @if ($bisaKelola)
                        <form method="POST" action="{{ route('spmi.templat.muat', $item) }}" class="mt-4 grid gap-2 sm:grid-cols-2">
                            @csrf
                            @if ($item->jenis === 'checklist')
                                <div class="sm:col-span-2">
                                    <label class="mb-1 block text-xs font-medium text-slate-500">Muat checklist ke periode (opsional)</label>
                                    <select name="periode_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                        <option value="">Bank checklist (tanpa periode)</option>
                                        @foreach ($periode as $p)
                                            <option value="{{ $p->id }}">{{ $p->nama }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @elseif ($item->jenis === 'borang')
                                <div class="sm:col-span-2">
                                    <label class="mb-1 block text-xs font-medium text-slate-500">Muat borang untuk prodi (opsional)</label>
                                    <select name="prodi_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                        <option value="">Tingkat institusi</option>
                                        @foreach ($prodi as $p)
                                            <option value="{{ $p->id }}">{{ $p->nama_lengkap }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif
                            <div class="sm:col-span-2">
                                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Muat templat</button>
                            </div>
                        </form>
                    @endif
                </div>
            @empty
                <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500 shadow-sm lg:col-span-2">Belum ada templat mutu.</div>
            @endforelse
        </div>

        @if ($bisaKelola)
            <div class="grid gap-4 lg:grid-cols-2">
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h3 class="text-sm font-semibold text-slate-900">Simpan Templat dari Data Standar Saat Ini</h3>
                    <p class="mt-1 text-xs text-slate-500">Semua standar dan indikator yang ada di kampus disimpan sebagai templat baru.</p>
                    <form method="POST" action="{{ route('spmi.templat.simpan-standar') }}" class="mt-3 space-y-3">
                        @csrf
                        @include('spmi.templat._form-simpan')
                    </form>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h3 class="text-sm font-semibold text-slate-900">Simpan Templat dari Data Checklist Saat Ini</h3>
                    <p class="mt-1 text-xs text-slate-500">Semua butir checklist AMI yang ada disimpan sebagai templat baru.</p>
                    <form method="POST" action="{{ route('spmi.templat.simpan-checklist') }}" class="mt-3 space-y-3">
                        @csrf
                        @include('spmi.templat._form-simpan')
                    </form>
                </div>
            </div>
        @endif
    </div>
@endsection
