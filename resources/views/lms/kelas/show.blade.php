@extends('layouts.app')

@section('judul', 'Materi & Pengumuman Kelas')

@section('konten')
    @php
        $bolehUbah = $bolehUbah ?? false;
    @endphp
    <div class="space-y-5">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-indigo-600">
                        {{ $kelas->mataKuliah?->kode }} &middot; Kelas {{ $kelas->kode_kelas }}
                    </p>
                    <h2 class="text-lg font-semibold text-slate-900">{{ $kelas->mataKuliah?->nama }}</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        {{ $kelas->mataKuliah?->sks }} SKS &middot; {{ $kelas->mataKuliah?->prodi?->nama }} &middot;
                        {{ $kelas->tahunAkademik?->label }} &middot; Dosen: {{ $kelas->dosen?->nama ?? '-' }}
                    </p>
                </div>
                <a href="{{ route('lms.kelas.index') }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali</a>
            </div>
        </div>

        @if ($bolehUbah)
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h3 class="text-sm font-semibold text-slate-900">Tambah Materi Ajar</h3>
                <form method="POST" action="{{ route('lms.materi.store', $kelas) }}" enctype="multipart/form-data" class="mt-4 space-y-4">
                    @csrf
                    <div class="grid gap-4 sm:grid-cols-3">
                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700">Pertemuan</label>
                            <input type="number" name="pertemuan" min="1" max="{{ $maxPertemuan }}" value="{{ old('pertemuan', 1) }}"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" required>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700">Status</label>
                            <select name="status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <option value="draft" @selected(old('status') === 'draft')>Draft</option>
                                <option value="terbit" @selected(old('status', 'terbit') === 'terbit')>Terbit</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700">Urutan</label>
                            <input type="number" name="urutan" min="0" value="{{ old('urutan', 0) }}"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Judul</label>
                        <input type="text" name="judul" value="{{ old('judul') }}" maxlength="200"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" required>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Deskripsi</label>
                        <textarea name="deskripsi" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('deskripsi') }}</textarea>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700">Lampiran File (opsional)</label>
                            <input type="file" name="file" accept=".pdf,.ppt,.pptx,.doc,.docx,.jpg,.jpeg,.png"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <p class="mt-1 text-xs text-slate-500">Maks 10 MB.</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700">Tautan Video/URL (opsional)</label>
                            <input type="url" name="tautan" value="{{ old('tautan') }}" maxlength="2048"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div class="flex justify-end">
                        <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                            Simpan Materi
                        </button>
                    </div>
                </form>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h3 class="text-sm font-semibold text-slate-900">Tulis Pengumuman</h3>
                <form method="POST" action="{{ route('lms.pengumuman.store', $kelas) }}" class="mt-4 space-y-4">
                    @csrf
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Judul</label>
                        <input type="text" name="judul" value="{{ old('judul') }}" maxlength="200"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" required>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Isi</label>
                        <textarea name="isi" rows="4" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" required>{{ old('isi') }}</textarea>
                    </div>
                    <div class="flex justify-end">
                        <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                            Kirim Pengumuman
                        </button>
                    </div>
                </form>
            </div>
        @endif

        @for ($p = 1; $p <= $maxPertemuan; $p++)
            @php $daftarMateri = $materi->get($p, collect()); @endphp
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h3 class="text-sm font-semibold text-slate-900">Pertemuan {{ $p }}</h3>
                @if ($daftarMateri->isEmpty())
                    <p class="mt-2 text-sm text-slate-500">Belum ada materi.</p>
                @else
                    <ul class="mt-3 space-y-3">
                        @foreach ($daftarMateri as $item)
                            <li class="rounded-xl border border-slate-100 bg-slate-50 p-4">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div class="min-w-0 flex-1">
                                        <p class="font-medium text-slate-900">
                                            {{ $item->judul }}
                                            @if ($item->status === 'draft')
                                                <span class="ml-2 rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-800">Draft</span>
                                            @endif
                                        </p>
                                        @if ($item->deskripsi)
                                            <p class="mt-1 text-sm text-slate-600">{{ $item->deskripsi }}</p>
                                        @endif
                                        <div class="mt-2 flex flex-wrap gap-3 text-sm">
                                            @if ($item->punyaFile())
                                                <a href="{{ route('lms.materi.unduh', $item) }}" class="text-indigo-600 hover:text-indigo-800">
                                                    Unduh {{ $item->file_nama ?? 'lampiran' }}
                                                </a>
                                            @endif
                                            @if ($item->tautan)
                                                <a href="{{ $item->tautan }}" target="_blank" rel="noopener" class="text-indigo-600 hover:text-indigo-800">
                                                    Buka tautan
                                                </a>
                                            @endif
                                        </div>
                                    </div>
                                    @if ($bolehUbah)
                                        <div class="flex flex-wrap gap-2">
                                            <form method="POST" action="{{ route('lms.materi.toggle', [$kelas, $item]) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">
                                                    {{ $item->status === 'terbit' ? 'Jadikan Draft' : 'Terbitkan' }}
                                                </button>
                                            </form>
                                            <a href="{{ route('lms.materi.edit', [$kelas, $item]) }}"
                                               class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">
                                                Ubah
                                            </a>
                                            <form method="POST" action="{{ route('lms.materi.destroy', [$kelas, $item]) }}"
                                                  onsubmit="return confirm('Hapus materi ini?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-50">
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @endfor

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h3 class="text-sm font-semibold text-slate-900">Tugas Kelas</h3>
            </div>

            @if ($bolehUbah)
                <form method="POST" action="{{ route('lms.tugas.store', $kelas) }}" enctype="multipart/form-data" class="mt-4 space-y-4 rounded-xl border border-slate-100 bg-slate-50 p-4">
                    @csrf
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700">Judul</label>
                            <input type="text" name="judul" value="{{ old('judul') }}" maxlength="200"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" required>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700">Tenggat (opsional)</label>
                            <input type="datetime-local" name="tenggat_at" value="{{ old('tenggat_at') }}"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700">Nilai Maksimal</label>
                            <input type="number" name="nilai_maksimal" min="1" max="1000" value="{{ old('nilai_maksimal', 100) }}"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700">Status</label>
                            <select name="status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <option value="draft" @selected(old('status') === 'draft')>Draft</option>
                                <option value="terbit" @selected(old('status', 'terbit') === 'terbit')>Terbit</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Deskripsi</label>
                        <textarea name="deskripsi" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('deskripsi') }}</textarea>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Lampiran Soal (opsional)</label>
                        <input type="file" name="file" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.zip"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div class="flex justify-end">
                        <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                            Tambah Tugas
                        </button>
                    </div>
                </form>
            @endif

            @if ($tugas->isEmpty())
                <p class="mt-3 text-sm text-slate-500">Belum ada tugas.</p>
            @else
                <ul class="mt-3 space-y-3">
                    @foreach ($tugas as $item)
                        <li class="rounded-xl border border-slate-100 bg-slate-50 p-4">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="min-w-0 flex-1">
                                    <p class="font-medium text-slate-900">
                                        {{ $item->judul }}
                                        @if ($item->status === 'draft')
                                            <span class="ml-2 rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-800">Draft</span>
                                        @endif
                                    </p>
                                    @if ($item->deskripsi)
                                        <p class="mt-1 text-sm text-slate-600">{{ $item->deskripsi }}</p>
                                    @endif
                                    <p class="mt-1 text-xs text-slate-500">
                                        Tenggat: {{ $item->tenggat_at?->format('d/m/Y H:i') ?? '-' }} &middot;
                                        Nilai maks: {{ $item->nilai_maksimal }}
                                    </p>
                                    @if ($item->punyaFile())
                                        <a href="{{ route('lms.tugas.soal.unduh', $item) }}" class="mt-2 inline-block text-sm text-indigo-600 hover:text-indigo-800">
                                            Unduh soal
                                        </a>
                                    @endif
                                </div>
                                <div class="flex flex-wrap gap-2">
                                    <a href="{{ route('lms.tugas.show', [$kelas, $item]) }}"
                                       class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">
                                        Detail
                                    </a>
                                    @if ($bolehUbah)
                                        <a href="{{ route('lms.tugas.edit', [$kelas, $item]) }}"
                                           class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">
                                            Ubah
                                        </a>
                                        <form method="POST" action="{{ route('lms.tugas.toggle', [$kelas, $item]) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">
                                                {{ $item->status === 'terbit' ? 'Jadikan Draft' : 'Terbitkan' }}
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('lms.tugas.destroy', [$kelas, $item]) }}"
                                              onsubmit="return confirm('Hapus tugas ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-50">
                                                Hapus
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h3 class="text-sm font-semibold text-slate-900">Kuis</h3>
            </div>

            @if ($bolehUbah)
                <form method="POST" action="{{ route('lms.kuis.store', $kelas) }}" class="mt-4 space-y-4 rounded-xl border border-slate-100 bg-slate-50 p-4">
                    @csrf
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700">Judul</label>
                            <input type="text" name="judul" value="{{ old('judul') }}" maxlength="200"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" required>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700">Status</label>
                            <select name="status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <option value="draft" @selected(old('status') === 'draft')>Draft</option>
                                <option value="terbit" @selected(old('status', 'terbit') === 'terbit')>Terbit</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700">Waktu Mulai (opsional)</label>
                            <input type="datetime-local" name="mulai_at" value="{{ old('mulai_at') }}"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700">Waktu Selesai (opsional)</label>
                            <input type="datetime-local" name="selesai_at" value="{{ old('selesai_at') }}"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700">Durasi (menit, opsional)</label>
                            <input type="number" name="durasi_menit" min="1" max="1440" value="{{ old('durasi_menit') }}"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700">Percobaan Maksimal</label>
                            <input type="number" name="max_percobaan" min="1" max="10" value="{{ old('max_percobaan', 1) }}"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700">Nilai Lulus (opsional)</label>
                            <input type="number" name="nilai_lulus" min="0" max="100" value="{{ old('nilai_lulus') }}"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Petunjuk</label>
                        <textarea name="petunjuk" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('petunjuk') }}</textarea>
                    </div>
                    <div class="flex flex-wrap gap-4 text-sm text-slate-700">
                        <label class="inline-flex items-center gap-2">
                            <input type="checkbox" name="acak_soal" value="1" @checked(old('acak_soal'))>
                            Acak urutan soal
                        </label>
                        <label class="inline-flex items-center gap-2">
                            <input type="checkbox" name="acak_pilihan" value="1" @checked(old('acak_pilihan'))>
                            Acak urutan pilihan
                        </label>
                        <label class="inline-flex items-center gap-2">
                            <input type="checkbox" name="tampilkan_nilai" value="1" @checked(old('tampilkan_nilai', true))>
                            Tampilkan nilai setelah selesai
                        </label>
                    </div>
                    <div class="flex justify-end">
                        <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                            Tambah Kuis
                        </button>
                    </div>
                </form>
            @endif

            @if ($kuis->isEmpty())
                <p class="mt-3 text-sm text-slate-500">Belum ada kuis.</p>
            @else
                <ul class="mt-3 space-y-3">
                    @foreach ($kuis as $item)
                        <li class="rounded-xl border border-slate-100 bg-slate-50 p-4">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="min-w-0 flex-1">
                                    <p class="font-medium text-slate-900">
                                        {{ $item->judul }}
                                        @if ($item->status === 'draft')
                                            <span class="ml-2 rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-800">Draft</span>
                                        @endif
                                    </p>
                                    <p class="mt-1 text-xs text-slate-500">
                                        Mulai: {{ $item->mulai_at?->format('d/m/Y H:i') ?? 'langsung' }} &middot;
                                        Selesai: {{ $item->selesai_at?->format('d/m/Y H:i') ?? '-' }} &middot;
                                        Durasi: {{ $item->durasi_menit ? $item->durasi_menit.' menit' : '-' }} &middot;
                                        Soal: {{ $item->soal()->count() }}
                                    </p>
                                </div>
                                <div class="flex flex-wrap gap-2">
                                    <a href="{{ route('lms.kuis.show', [$kelas, $item]) }}"
                                       class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">
                                        Detail
                                    </a>
                                    @if ($bolehUbah)
                                        <a href="{{ route('lms.kuis.edit', [$kelas, $item]) }}"
                                           class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">
                                            Ubah
                                        </a>
                                        <form method="POST" action="{{ route('lms.kuis.toggle', [$kelas, $item]) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">
                                                {{ $item->status === 'terbit' ? 'Jadikan Draft' : 'Terbitkan' }}
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('lms.kuis.destroy', [$kelas, $item]) }}"
                                              onsubmit="return confirm('Hapus kuis ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-50">
                                                Hapus
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h3 class="text-sm font-semibold text-slate-900">Forum Diskusi</h3>
                <a href="{{ route('lms.forum.index', $kelas) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">
                    Buka forum
                </a>
            </div>

            @if (auth()->user()->isMahasiswa() || $bolehUbah)
                <form method="POST" action="{{ route('lms.forum.store', $kelas) }}" enctype="multipart/form-data" class="mt-4 space-y-3 rounded-xl border border-slate-100 bg-slate-50 p-4">
                    @csrf
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Judul Topik</label>
                        <input type="text" name="judul" value="{{ old('judul') }}" maxlength="200"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" required>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Isi</label>
                        <textarea name="isi" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" required>{{ old('isi') }}</textarea>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Lampiran (opsional)</label>
                        <input type="file" name="file" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.zip"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div class="flex justify-end">
                        <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                            Buat Topik
                        </button>
                    </div>
                </form>
            @endif

            @if ($forumTopik->isEmpty())
                <p class="mt-3 text-sm text-slate-500">Belum ada topik diskusi.</p>
            @else
                <ul class="mt-3 space-y-2">
                    @foreach ($forumTopik as $topik)
                        <li class="rounded-xl border border-slate-100 bg-slate-50 p-3">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="min-w-0 flex-1">
                                    <a href="{{ route('lms.forum.show', $topik) }}" class="font-medium text-slate-900 hover:text-indigo-700">
                                        {{ $topik->judul }}
                                    </a>
                                    @if ($topik->is_pinned)
                                        <span class="ml-2 rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-800">Pin</span>
                                    @endif
                                    @if ($topik->status === 'tutup')
                                        <span class="ml-2 rounded-full bg-slate-200 px-2 py-0.5 text-xs font-semibold text-slate-700">Tutup</span>
                                    @endif
                                    <p class="mt-1 text-xs text-slate-500">
                                        {{ $topik->penulis?->name }} &middot; {{ $topik->created_at?->format('d/m/Y H:i') }} &middot;
                                        {{ $topik->balasan()->count() }} balasan
                                    </p>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h3 class="text-sm font-semibold text-slate-900">Presensi Online</h3>
                <a href="{{ route('lms.presensi.index', $kelas) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">
                    Buka presensi
                </a>
            </div>
            <p class="mt-2 text-sm text-slate-600">
                Sesi sedang buka: {{ $sesiPresensiBuka }}
            </p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h3 class="text-sm font-semibold text-slate-900">Nilai LMS</h3>
                <a href="{{ route('lms.nilai.index', $kelas) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">
                    Buka nilai
                </a>
            </div>
            <p class="mt-2 text-sm text-slate-600">
                Integrasi nilai LMS ke komponen penilaian kelas.
            </p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h3 class="text-sm font-semibold text-slate-900">Pengumuman Kelas</h3>
            @if ($pengumuman->isEmpty())
                <p class="mt-2 text-sm text-slate-500">Belum ada pengumuman.</p>
            @else
                <ul class="mt-3 space-y-3">
                    @foreach ($pengumuman as $info)
                        <li class="rounded-xl border border-slate-100 bg-slate-50 p-4">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <p class="font-medium text-slate-900">{{ $info->judul }}</p>
                                    <p class="mt-1 text-sm text-slate-600 whitespace-pre-line">{{ $info->isi }}</p>
                                    <p class="mt-2 text-xs text-slate-400">
                                        {{ $info->penulis?->name ?? '-' }} &middot; {{ $info->created_at?->format('d/m/Y H:i') }}
                                    </p>
                                </div>
                                @if ($bolehUbah || $info->user_id === auth()->id())
                                    <form method="POST" action="{{ route('lms.pengumuman.destroy', [$kelas, $info]) }}"
                                          onsubmit="return confirm('Hapus pengumuman ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-50">
                                            Hapus
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
@endsection
