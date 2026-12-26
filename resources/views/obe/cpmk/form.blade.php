@extends('layouts.app')

@section('judul', $item->id ? 'Ubah CPMK' : 'Tambah CPMK')

@section('konten')
    <div class="mx-auto max-w-4xl space-y-5">
        <div class="poles-card poles-card-pad">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="poles-heading-md">{{ $item->id ? 'Ubah CPMK' : 'Tambah CPMK' }}</h2>
                    <p class="mt-1 text-sm poles-body">Lengkapi data CPMK, sub-CPMK, dan indikator.</p>
                </div>
                <a href="{{ route('obe.cpmk.index') }}" class="poles-btn poles-btn-secondary">Kembali</a>
            </div>

            @if ($errors->any())
                <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    <p class="font-semibold">Periksa kembali isian berikut:</p>
                    <ul class="mt-2 list-disc pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST"
                  action="{{ $item->id ? route('obe.cpmk.update', $item) : route('obe.cpmk.store') }}"
                  class="mt-5 space-y-4">
                @csrf
                @if ($item->id)
                    @method('PUT')
                @endif

                <div>
                    <label for="mata_kuliah_id" class="mb-1 block text-sm font-medium" style="color: var(--poles-ink)">Mata Kuliah</label>
                    <select id="mata_kuliah_id" name="mata_kuliah_id" required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[var(--tema-utama)] focus:outline-none focus:ring-2 focus:ring-[var(--tema-utama)]/20">
                        <option value="">Pilih mata kuliah</option>
                        @foreach ($daftarMk as $mk)
                            <option value="{{ $mk->id }}" @selected(old('mata_kuliah_id', $item->mata_kuliah_id ?? $mataKuliahId) == $mk->id)>
                                {{ $mk->kode }} &mdash; {{ $mk->nama }}
                            </option>
                        @endforeach
                    </select>
                    @error('mata_kuliah_id')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="kode" class="mb-1 block text-sm font-medium" style="color: var(--poles-ink)">Kode</label>
                        <input id="kode" name="kode" type="text" value="{{ old('kode', $item->kode) }}" required
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[var(--tema-utama)] focus:outline-none focus:ring-2 focus:ring-[var(--tema-utama)]/20">
                        @error('kode')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="urutan" class="mb-1 block text-sm font-medium" style="color: var(--poles-ink)">Urutan</label>
                        <input id="urutan" name="urutan" type="number" min="0" value="{{ old('urutan', $item->urutan ?? 0) }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[var(--tema-utama)] focus:outline-none focus:ring-2 focus:ring-[var(--tema-utama)]/20">
                        @error('urutan')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label for="deskripsi" class="mb-1 block text-sm font-medium" style="color: var(--poles-ink)">Deskripsi</label>
                    <textarea id="deskripsi" name="deskripsi" rows="4"
                              class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[var(--tema-utama)] focus:outline-none focus:ring-2 focus:ring-[var(--tema-utama)]/20">{{ old('deskripsi', $item->deskripsi) }}</textarea>
                    @error('deskripsi')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex justify-end gap-2">
                    <a href="{{ route('obe.cpmk.index') }}" class="poles-btn poles-btn-secondary">Batal</a>
                    <button type="submit" class="poles-btn poles-btn-primary">Simpan CPMK</button>
                </div>
            </form>

            @if ($item->id)
                <div class="mt-8 space-y-6">
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5">
                        <h3 class="text-sm font-semibold text-slate-900">Sub-CPMK</h3>
                        <form method="POST" action="{{ route('obe.cpmk.sub.store', $item) }}" class="mt-3 grid gap-3 md:grid-cols-4">
                            @csrf
                            <input name="kode" placeholder="Kode" required class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <input name="deskripsi" placeholder="Deskripsi" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <input name="urutan" type="number" min="0" placeholder="Urutan" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <button type="submit" class="poles-btn poles-btn-primary" style="min-height:40px;">Tambah</button>
                        </form>

                        <div class="mt-4 space-y-4">
                            @forelse ($item->subCpmk as $sub)
                                <div class="rounded-xl border border-slate-200 bg-white p-4">
                                    <div class="flex flex-wrap items-start justify-between gap-3">
                                        <div>
                                            <p class="font-medium text-slate-900">{{ $sub->kode }}</p>
                                            <p class="text-sm text-slate-600">{{ $sub->deskripsi }}</p>
                                        </div>
                                        <form method="POST" action="{{ route('obe.cpmk.sub.destroy', $sub) }}"
                                              onsubmit="return confirm('Hapus sub-CPMK ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="poles-btn" style="min-height:32px;padding:4px 12px;font-size:12px;border-color:#fecaca;color:#b91c1c;background:#fff;">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>

                                    <form method="POST" action="{{ route('obe.cpmk.indikator.store', $sub) }}" class="mt-3 grid gap-3 md:grid-cols-4">
                                        @csrf
                                        <input name="kode" placeholder="Kode indikator" required class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                        <input name="deskripsi" placeholder="Deskripsi indikator" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                        <input name="urutan" type="number" min="0" placeholder="Urutan" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                        <button type="submit" class="poles-btn poles-btn-secondary" style="min-height:40px;">Tambah Indikator</button>
                                    </form>

                                    @if ($sub->indikator->isNotEmpty())
                                        <ul class="mt-3 space-y-2">
                                            @foreach ($sub->indikator as $indikator)
                                                <li class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-slate-100 bg-slate-50 px-3 py-2 text-sm">
                                                    <span class="text-slate-700">
                                                        <span class="font-medium text-slate-900">{{ $indikator->kode }}</span>
                                                        &mdash; {{ $indikator->deskripsi }}
                                                    </span>
                                                    <form method="POST" action="{{ route('obe.cpmk.indikator.destroy', $indikator) }}"
                                                          onsubmit="return confirm('Hapus indikator ini?');">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="text-xs text-rose-600 hover:text-rose-800">Hapus</button>
                                                    </form>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </div>
                            @empty
                                <p class="text-sm text-slate-500">Belum ada sub-CPMK.</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection
