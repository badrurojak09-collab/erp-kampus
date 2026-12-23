@extends('layouts.app')

@section('judul', 'Hero & Tampilan Landing Page')

@section('konten')
    @include('cms.partials.nav')

    <div class="max-w-4xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <p class="mb-5 text-sm text-slate-500">
            Atur bagian Hero, Sambutan Pimpinan, Footer, serta visibilitas setiap seksi pada halaman depan publik.
            Kolom yang dikosongkan otomatis memakai data dari <strong>Identitas &amp; Kontak</strong> (Konten Website).
        </p>

        <form method="POST" action="{{ route('cms.pengaturan.update') }}" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @method('PUT')

            @include('master.partials.kesalahan-validasi')

            {{-- HERO SECTION --}}
            <section class="space-y-4">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-indigo-700">Hero Section</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="hero_kicker" class="mb-1 block text-sm font-medium text-slate-700">Label Atas (Kicker)</label>
                        <input id="hero_kicker" name="hero_kicker" type="text" maxlength="100"
                               value="{{ old('hero_kicker', $cms->hero_kicker) }}"
                               placeholder="Contoh: Penerimaan Mahasiswa Baru 2026"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="hero_judul" class="mb-1 block text-sm font-medium text-slate-700">Judul Utama Hero</label>
                        <input id="hero_judul" name="hero_judul" type="text" maxlength="200"
                               value="{{ old('hero_judul', $cms->hero_judul) }}"
                               placeholder="{{ $sistem->nama_institusi }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="hero_subjudul" class="mb-1 block text-sm font-medium text-slate-700">Subjudul Hero</label>
                        <textarea id="hero_subjudul" name="hero_subjudul" rows="3"
                                  placeholder="{{ $sistem->tagline_tampil }}"
                                  class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('hero_subjudul', $cms->hero_subjudul) }}</textarea>
                    </div>

                    <div>
                        <label for="hero_cta_primer_label" class="mb-1 block text-sm font-medium text-slate-700">Label Tombol Utama</label>
                        <input id="hero_cta_primer_label" name="hero_cta_primer_label" type="text" maxlength="60"
                               value="{{ old('hero_cta_primer_label', $cms->hero_cta_primer_label) }}" placeholder="Daftar PMB"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="hero_cta_primer_url" class="mb-1 block text-sm font-medium text-slate-700">URL Tombol Utama (opsional)</label>
                        <input id="hero_cta_primer_url" name="hero_cta_primer_url" type="text" maxlength="255"
                               value="{{ old('hero_cta_primer_url', $cms->hero_cta_primer_url) }}" placeholder="Kosong = halaman PMB"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="hero_cta_sekunder_label" class="mb-1 block text-sm font-medium text-slate-700">Label Tombol Sekunder</label>
                        <input id="hero_cta_sekunder_label" name="hero_cta_sekunder_label" type="text" maxlength="60"
                               value="{{ old('hero_cta_sekunder_label', $cms->hero_cta_sekunder_label) }}" placeholder="Masuk"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="hero_cta_sekunder_url" class="mb-1 block text-sm font-medium text-slate-700">URL Tombol Sekunder (opsional)</label>
                        <input id="hero_cta_sekunder_url" name="hero_cta_sekunder_url" type="text" maxlength="255"
                               value="{{ old('hero_cta_sekunder_url', $cms->hero_cta_sekunder_url) }}" placeholder="Kosong = halaman Login"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>

                    <div class="sm:col-span-2">
                        <label for="hero_gambar" class="mb-1 block text-sm font-medium text-slate-700">Banner / Foto Hero (opsional)</label>
                        @if ($cms->hero_gambar_url)
                            <img src="{{ $cms->hero_gambar_url }}" alt="Banner Hero" class="mb-2 h-36 w-full max-w-md rounded-xl border border-slate-200 object-cover">
                        @endif
                        <input id="hero_gambar" name="hero_gambar" type="file" accept=".jpg,.jpeg,.png,.webp"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <p class="mt-1 text-xs text-slate-500">JPG, PNG, atau WEBP maksimal 3 MB. Disarankan rasio 4:3 atau potret. Jika kosong, memakai poster bertema otomatis.</p>
                        @if ($cms->hero_gambar)
                            <label class="mt-2 flex items-center gap-2 text-sm text-slate-600">
                                <input type="checkbox" name="hapus_hero_gambar" value="1" class="h-4 w-4 rounded border-slate-300 text-indigo-600">
                                Hapus banner hero
                            </label>
                        @endif
                    </div>
                </div>
            </section>

            {{-- SAMBUTAN PIMPINAN --}}
            <section class="space-y-4 border-t border-slate-200 pt-6">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-indigo-700">Sambutan Pimpinan</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="sambutan_nama" class="mb-1 block text-sm font-medium text-slate-700">Nama Pimpinan</label>
                        <input id="sambutan_nama" name="sambutan_nama" type="text" maxlength="150"
                               value="{{ old('sambutan_nama', $cms->sambutan_nama) }}" placeholder="Prof. Dr. ..."
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="sambutan_jabatan" class="mb-1 block text-sm font-medium text-slate-700">Jabatan</label>
                        <input id="sambutan_jabatan" name="sambutan_jabatan" type="text" maxlength="120"
                               value="{{ old('sambutan_jabatan', $cms->sambutan_jabatan) }}" placeholder="Rektor / Ketua / Direktur"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="sambutan_kutipan" class="mb-1 block text-sm font-medium text-slate-700">Kutipan Singkat (Highlight)</label>
                        <input id="sambutan_kutipan" name="sambutan_kutipan" type="text" maxlength="400"
                               value="{{ old('sambutan_kutipan', $cms->sambutan_kutipan) }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="sambutan_isi" class="mb-1 block text-sm font-medium text-slate-700">Isi Sambutan</label>
                        <textarea id="sambutan_isi" name="sambutan_isi" rows="4"
                                  class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('sambutan_isi', $cms->sambutan_isi) }}</textarea>
                        <p class="mt-1 text-xs text-slate-500">Kosongkan untuk memakai sambutan default dari Konten Website.</p>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="sambutan_foto" class="mb-1 block text-sm font-medium text-slate-700">Foto Pimpinan (opsional)</label>
                        @if ($cms->sambutan_foto_url)
                            <img src="{{ $cms->sambutan_foto_url }}" alt="Foto pimpinan" class="mb-2 h-28 w-24 rounded-xl border border-slate-200 object-cover object-top">
                        @endif
                        <input id="sambutan_foto" name="sambutan_foto" type="file" accept=".jpg,.jpeg,.png,.webp"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @if ($cms->sambutan_foto)
                            <label class="mt-2 flex items-center gap-2 text-sm text-slate-600">
                                <input type="checkbox" name="hapus_sambutan_foto" value="1" class="h-4 w-4 rounded border-slate-300 text-indigo-600">
                                Hapus foto pimpinan
                            </label>
                        @endif
                    </div>
                </div>
            </section>

            {{-- FOOTER & QUICK LINKS --}}
            <section class="space-y-4 border-t border-slate-200 pt-6">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-indigo-700">Footer &amp; Tautan Cepat</h2>
                <div class="grid gap-4">
                    <div>
                        <label for="footer_deskripsi" class="mb-1 block text-sm font-medium text-slate-700">Deskripsi Singkat Footer</label>
                        <textarea id="footer_deskripsi" name="footer_deskripsi" rows="2" maxlength="600"
                                  class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('footer_deskripsi', $cms->footer_deskripsi) }}</textarea>
                    </div>
                    <div>
                        <label for="footer_copyright" class="mb-1 block text-sm font-medium text-slate-700">Teks Copyright</label>
                        <input id="footer_copyright" name="footer_copyright" type="text" maxlength="200"
                               value="{{ old('footer_copyright', $cms->footer_copyright) }}"
                               placeholder="© :tahun :nama. Seluruh hak cipta dilindungi."
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <p class="mt-1 text-xs text-slate-500">Gunakan <code>:tahun</code> dan <code>:nama</code> sebagai penanda otomatis.</p>
                    </div>
                    <div>
                        <p class="mb-2 text-sm font-medium text-slate-700">Quick Links Footer (kosongkan semua untuk tautan bawaan)</p>
                        <div class="space-y-2">
                            @foreach ($quickLinks as $idx => $link)
                                <div class="grid gap-2 sm:grid-cols-2">
                                    <input name="footer_quick_links[{{ $idx }}][label]" type="text" maxlength="60"
                                           value="{{ $link['label'] }}" placeholder="Label tautan (mis. PMB Online)"
                                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                    <input name="footer_quick_links[{{ $idx }}][url]" type="text" maxlength="255"
                                           value="{{ $link['url'] }}" placeholder="URL (mis. /pmb atau https://...)"
                                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </section>

            {{-- VISIBILITAS SEKSI --}}
            <section class="space-y-3 border-t border-slate-200 pt-6">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-indigo-700">Seksi yang Ditampilkan di Beranda</h2>
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ([
                        'tampil_statistik' => 'Statistik / Capaian',
                        'tampil_prodi' => 'Program Studi',
                        'tampil_sambutan' => 'Sambutan Pimpinan',
                        'tampil_fasilitas' => 'Fasilitas Kampus',
                        'tampil_berita' => 'Berita & Agenda',
                        'tampil_pengumuman' => 'Pengumuman Resmi',
                        'tampil_cta_pmb' => 'Banner Ajakan PMB',
                    ] as $kolom => $label)
                        <label class="flex items-center gap-2.5 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-700">
                            <input type="checkbox" name="{{ $kolom }}" value="1"
                                   @checked(old($kolom, $cms->{$kolom}))
                                   class="h-4 w-4 rounded border-slate-300 text-indigo-600">
                            <span>{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            </section>

            <div class="flex justify-end border-t border-slate-200 pt-4">
                <button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
                    Simpan Pengaturan
                </button>
            </div>
        </form>
    </div>
@endsection
