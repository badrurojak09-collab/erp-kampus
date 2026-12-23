@extends('layouts.app')

@section('judul', 'Program Studi di Beranda')

@section('konten')
    @include('cms.partials.nav')

    @include('master.partials.kesalahan-validasi')

    <div class="mb-5 rounded-2xl border border-slate-200 bg-white p-5 text-sm text-slate-600 shadow-sm">
        Daftar ini diambil langsung dari data master <strong>Program Studi</strong> tanpa duplikasi.
        Anda hanya mengatur apakah program studi tampil di halaman depan, label unggulan, deskripsi singkat, gambar, dan urutan tampil.
    </div>

    <div class="space-y-4">
        @forelse ($prodi as $item)
            @php
                $meta = $pengaturan->get($item->id);
                $isTampil = $meta ? $meta->is_tampil : true;
                $isUnggulan = $meta ? $meta->is_unggulan : false;
                $deskripsi = $meta?->deskripsi_singkat ?? '';
                $urutan = $meta?->urutan ?? 0;
            @endphp
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                    <div>
                        <span class="inline-block rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-semibold text-indigo-700">{{ $item->jenjang }}</span>
                        <h2 class="mt-1 text-base font-semibold text-slate-900">{{ $item->nama }} <span class="text-xs font-normal text-slate-500">({{ $item->kode_prodi }})</span></h2>
                        @if ($adaFakultas && $item->fakultas)
                            <p class="text-xs text-slate-500">{{ $item->fakultas->nama }}</p>
                        @endif
                    </div>
                    @if ($item->akreditasiTerbaru?->peringkat)
                        <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">
                            Akreditasi {{ $item->akreditasiTerbaru->peringkat }}
                        </span>
                    @endif
                </div>

                <form method="POST" action="{{ route('cms.prodi.update', $item) }}" enctype="multipart/form-data" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-12">
                    @csrf
                    @method('PUT')

                    <div class="sm:col-span-2 lg:col-span-6">
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Deskripsi Singkat untuk Beranda</label>
                        <textarea name="deskripsi_singkat" rows="2" maxlength="500" placeholder="Ringkasan kompetensi atau prospek karier lulusan..."
                                  class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ $deskripsi }}</textarea>
                    </div>

                    <div class="lg:col-span-2">
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Urutan</label>
                        <input name="urutan" type="number" min="0" max="999" value="{{ $urutan }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>

                    <div class="lg:col-span-4">
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Gambar Kartu (opsional)</label>
                        @if ($meta?->gambar_url)
                            <img src="{{ $meta->gambar_url }}" alt="{{ $item->nama }}" class="mb-2 h-16 w-28 rounded-lg border border-slate-200 object-cover">
                        @endif
                        <input name="gambar" type="file" accept=".jpg,.jpeg,.png,.webp"
                               class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                        @if ($meta?->gambar)
                            <label class="mt-1.5 flex items-center gap-1.5 text-xs text-slate-600">
                                <input type="checkbox" name="hapus_gambar" value="1" class="h-3.5 w-3.5 rounded border-slate-300 text-indigo-600">
                                Hapus gambar
                            </label>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 sm:col-span-2 lg:col-span-12">
                        <div class="flex flex-wrap gap-5">
                            <label class="flex items-center gap-2 text-sm text-slate-700">
                                <input type="checkbox" name="is_tampil" value="1" @checked($isTampil) class="h-4 w-4 rounded border-slate-300 text-indigo-600">
                                Tampilkan di Beranda
                            </label>
                            <label class="flex items-center gap-2 text-sm text-slate-700">
                                <input type="checkbox" name="is_unggulan" value="1" @checked($isUnggulan) class="h-4 w-4 rounded border-slate-300 text-indigo-600">
                                Tandai Unggulan
                            </label>
                        </div>

                        <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-700">
                            Simpan Pengaturan
                        </button>
                    </div>
                </form>
            </div>
        @empty
            <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500">
                Belum ada data program studi di master akademik.
            </div>
        @endforelse
    </div>
@endsection
