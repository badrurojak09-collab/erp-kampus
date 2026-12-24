@extends('layouts.app')

@section('judul', 'Label QR Eksemplar')

@section('konten')
    @php
        $queryPdf = array_filter([
            'q' => $filter['q'],
            'kategori' => $filter['kategori'],
            'lokasi_rak' => $filter['lokasi_rak'],
            'buku_id' => $filter['buku_id'],
            'status' => $filter['status'],
        ], fn ($nilai) => $nilai !== null && $nilai !== '');
    @endphp

    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-sm text-slate-600">
                    Cetak label QR satuan atau batch berdasarkan kategori, lokasi rak, atau buku pada kertas A4 (3 kolom per baris).
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('perpustakaan.buku.index') }}" class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Data Buku</a>
                <a href="{{ route('perpustakaan.label.pdf', $queryPdf) }}" target="_blank" class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-600 px-3.5 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2M6 14h12v8H6z"/></svg>
                    Cetak PDF A4
                </a>
                <a href="{{ route('perpustakaan.label.pdf', array_merge($queryPdf, ['unduh' => 1])) }}" class="inline-flex items-center gap-1.5 rounded-lg border border-indigo-200 bg-indigo-50 px-3.5 py-2 text-sm font-medium text-indigo-800 hover:bg-indigo-100">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0-4-4m4 4 4-4M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/></svg>
                    Unduh PDF
                </a>
            </div>
        </div>

        <form method="GET" action="{{ route('perpustakaan.label.index') }}" class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-12">
                <div class="lg:col-span-3">
                    <label for="q" class="mb-1 block text-xs font-medium text-slate-600">Cari</label>
                    <input id="q" name="q" type="search" value="{{ $filter['q'] }}" placeholder="Kode inventaris atau judul" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                </div>
                <div class="lg:col-span-3">
                    <label for="kategori" class="mb-1 block text-xs font-medium text-slate-600">Kategori</label>
                    <select id="kategori" name="kategori" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua Kategori</option>
                        @foreach ($daftarKategori as $kat)
                            <option value="{{ $kat->id }}" @selected((string) $filter['kategori'] === (string) $kat->id)>{{ $kat->label_lengkap }}</option>
                        @endforeach
                        @foreach ($kategoriTeks as $item)
                            <option value="{{ $item }}" @selected($filter['kategori'] === $item)>{{ $item }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="lg:col-span-2">
                    <label for="lokasi_rak" class="mb-1 block text-xs font-medium text-slate-600">Lokasi Rak</label>
                    <select id="lokasi_rak" name="lokasi_rak" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua Rak</option>
                        @foreach ($daftarRak as $rak)
                            <option value="{{ $rak }}" @selected($filter['lokasi_rak'] === $rak)>{{ $rak }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="lg:col-span-2">
                    <label for="status" class="mb-1 block text-xs font-medium text-slate-600">Status Eksemplar</label>
                    <select id="status" name="status" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua Status</option>
                        @foreach (\App\Models\EksemplarBuku::STATUS as $kunci => $label)
                            <option value="{{ $kunci }}" @selected($filter['status'] === $kunci)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-end gap-2 lg:col-span-2">
                    <button type="submit" class="w-full rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Tampilkan</button>
                </div>
            </div>
            @if ($bukuTerpilih)
                <input type="hidden" name="buku_id" value="{{ $bukuTerpilih->id }}">
                <div class="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-2 text-xs text-indigo-800">
                    <span>Filter buku aktif: <strong>{{ $bukuTerpilih->judul }}</strong></span>
                    <a href="{{ route('perpustakaan.label.index') }}" class="font-semibold underline">Hapus filter buku</a>
                </div>
            @endif
        </form>

        <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-slate-600">
            <p>
                Ditemukan <strong class="text-slate-900">{{ number_format($eksemplar->total(), 0, ',', '.') }}</strong> eksemplar.
                @if ($eksemplar->total() > $batasLabel)
                    <span class="font-medium text-amber-700">PDF batch dibatasi {{ $batasLabel }} label pertama per unduhan agar ringan di server.</span>
                @endif
            </p>
        </div>

        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($eksemplar as $item)
                @php
                    $qrUri = $qrList[$item->id] ?? null;
                    $rakTampil = trim((string) ($item->lokasi_rak ?: ($item->buku?->lokasi_rak ?: '-')));
                    $rakLabel = $rakTampil !== '-' && stripos($rakTampil, 'rak ') === 0 ? $rakTampil : 'Rak: '.$rakTampil;
                @endphp
                <div class="flex flex-col overflow-hidden rounded-xl border border-dashed border-indigo-300 bg-slate-50 shadow-sm">
                    <div class="flex items-center justify-between gap-2 bg-indigo-600 px-3 py-1.5 text-[11px] font-semibold uppercase tracking-wide text-white">
                        <span class="truncate">{{ $perpustakaan['nama_perpustakaan'] }}</span>
                        <span class="shrink-0 rounded bg-white/20 px-1.5 py-0.5 text-[10px]">{{ $item->label_status }}</span>
                    </div>
                    <div class="flex flex-1 items-start gap-3 p-3">
                        <div class="shrink-0 rounded-lg border border-slate-200 bg-white p-1.5">
                            @if ($qrUri)
                                <img src="{{ $qrUri }}" alt="QR {{ $item->kode_inventaris }}" class="h-28 w-28">
                            @else
                                <div class="flex h-28 w-28 items-center justify-center text-xs text-slate-400">QR</div>
                            @endif
                        </div>
                        <div class="min-w-0 flex-1 space-y-1">
                            <p class="break-all font-mono text-xs font-bold text-indigo-800">{{ $item->kode_inventaris }}</p>
                            <p class="line-clamp-2 text-sm font-semibold leading-snug text-slate-900">{{ $item->buku?->judul ?? '-' }}</p>
                            <p class="inline-block rounded border border-indigo-200 bg-indigo-50 px-2 py-0.5 text-[11px] font-medium text-indigo-800">
                                {{ $rakLabel }}
                            </p>
                        </div>
                    </div>
                    <div class="flex items-center justify-end gap-2 border-t border-slate-200 bg-white px-3 py-2 text-xs">
                        <a href="{{ route('perpustakaan.eksemplar.label', $item) }}" target="_blank" class="rounded-lg border border-indigo-200 bg-indigo-50 px-2.5 py-1 font-medium text-indigo-800 hover:bg-indigo-100">Cetak 1 Label</a>
                        <a href="{{ route('perpustakaan.eksemplar.label', ['eksemplar' => $item, 'unduh' => 1]) }}" class="rounded-lg border border-slate-300 px-2.5 py-1 font-medium text-slate-700 hover:bg-slate-100">Unduh</a>
                    </div>
                </div>
            @empty
                <div class="col-span-full rounded-2xl border border-slate-200 bg-white px-5 py-10 text-center text-sm text-slate-500">
                    Tidak ada eksemplar buku yang cocok dengan filter ini.
                </div>
            @endforelse
        </div>

        @if ($eksemplar->hasPages())
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                {{ $eksemplar->links() }}
            </div>
        @endif
    </div>
@endsection
