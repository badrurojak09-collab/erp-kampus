@extends('layouts.app')

@section('judul', 'Ubah Tugas')

@section('konten')
    <div class="max-w-3xl space-y-5">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-lg font-semibold text-slate-900">Ubah Tugas</h2>
            <form method="POST" action="{{ route('lms.tugas.update', [$kelas, $tugas]) }}" enctype="multipart/form-data" class="mt-4 space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Judul</label>
                    <input type="text" name="judul" value="{{ old('judul', $tugas->judul) }}" maxlength="200"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" required>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Tenggat (opsional)</label>
                        <input type="datetime-local" name="tenggat_at"
                               value="{{ old('tenggat_at', $tugas->tenggat_at?->format('Y-m-d\\TH:i')) }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Nilai Maksimal</label>
                        <input type="number" name="nilai_maksimal" min="1" max="1000" value="{{ old('nilai_maksimal', $tugas->nilai_maksimal) }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Status</label>
                        <select name="status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="draft" @selected(old('status', $tugas->status) === 'draft')>Draft</option>
                            <option value="terbit" @selected(old('status', $tugas->status) === 'terbit')>Terbit</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Deskripsi</label>
                    <textarea name="deskripsi" rows="4" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('deskripsi', $tugas->deskripsi) }}</textarea>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Ganti Lampiran Soal (opsional)</label>
                    <input type="file" name="file" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.zip"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @if ($tugas->punyaFile())
                        <p class="mt-1 text-xs text-slate-500">Lampiran saat ini: {{ $tugas->file_nama }}</p>
                    @endif
                </div>
                <div class="flex justify-between">
                    <a href="{{ route('lms.tugas.show', [$kelas, $tugas]) }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali</a>
                    <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
