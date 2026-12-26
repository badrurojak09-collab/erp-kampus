@extends('layouts.app')

@section('judul', 'Ubah Materi Ajar')

@section('konten')
    <div class="max-w-3xl space-y-5">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-lg font-semibold text-slate-900">Ubah Materi Ajar</h2>
            <form method="POST" action="{{ route('lms.materi.update', [$kelas, $materi]) }}" enctype="multipart/form-data" class="mt-4 space-y-4">
                @csrf
                @method('PUT')
                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Pertemuan</label>
                        <input type="number" name="pertemuan" min="1" max="{{ $maxPertemuan }}" value="{{ old('pertemuan', $materi->pertemuan) }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" required>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Status</label>
                        <select name="status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="draft" @selected(old('status', $materi->status) === 'draft')>Draft</option>
                            <option value="terbit" @selected(old('status', $materi->status) === 'terbit')>Terbit</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Urutan</label>
                        <input type="number" name="urutan" min="0" value="{{ old('urutan', $materi->urutan) }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Judul</label>
                    <input type="text" name="judul" value="{{ old('judul', $materi->judul) }}" maxlength="200"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" required>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Deskripsi</label>
                    <textarea name="deskripsi" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('deskripsi', $materi->deskripsi) }}</textarea>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Ganti Lampiran (opsional)</label>
                        <input type="file" name="file" accept=".pdf,.ppt,.pptx,.doc,.docx,.jpg,.jpeg,.png"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @if ($materi->punyaFile())
                            <p class="mt-1 text-xs text-slate-500">Lampiran saat ini: {{ $materi->file_nama }}</p>
                        @endif
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Tautan Video/URL</label>
                        <input type="url" name="tautan" value="{{ old('tautan', $materi->tautan) }}" maxlength="2048"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
                <div class="flex justify-between">
                    <a href="{{ route('lms.kelas.show', $kelas) }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali</a>
                    <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
