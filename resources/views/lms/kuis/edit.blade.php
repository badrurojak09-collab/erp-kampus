@extends('layouts.app')

@section('judul', 'Ubah Kuis')

@section('konten')
    <div class="max-w-3xl space-y-5">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-lg font-semibold text-slate-900">Ubah Kuis</h2>
            <form method="POST" action="{{ route('lms.kuis.update', [$kelas, $kuis]) }}" class="mt-4 space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Judul</label>
                    <input type="text" name="judul" value="{{ old('judul', $kuis->judul) }}" maxlength="200"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" required>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Status</label>
                        <select name="status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="draft" @selected(old('status', $kuis->status) === 'draft')>Draft</option>
                            <option value="terbit" @selected(old('status', $kuis->status) === 'terbit')>Terbit</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Waktu Mulai (opsional)</label>
                        <input type="datetime-local" name="mulai_at"
                               value="{{ old('mulai_at', $kuis->mulai_at?->format('Y-m-d\\TH:i')) }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Waktu Selesai (opsional)</label>
                        <input type="datetime-local" name="selesai_at"
                               value="{{ old('selesai_at', $kuis->selesai_at?->format('Y-m-d\\TH:i')) }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Durasi (menit, opsional)</label>
                        <input type="number" name="durasi_menit" min="1" max="1440"
                               value="{{ old('durasi_menit', $kuis->durasi_menit) }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Percobaan Maksimal</label>
                        <input type="number" name="max_percobaan" min="1" max="10"
                               value="{{ old('max_percobaan', $kuis->max_percobaan) }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Nilai Lulus (opsional)</label>
                        <input type="number" name="nilai_lulus" min="0" max="100"
                               value="{{ old('nilai_lulus', $kuis->nilai_lulus) }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Petunjuk</label>
                    <textarea name="petunjuk" rows="4" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('petunjuk', $kuis->petunjuk) }}</textarea>
                </div>
                <div class="flex flex-wrap gap-4 text-sm text-slate-700">
                    <label class="inline-flex items-center gap-2">
                        <input type="checkbox" name="acak_soal" value="1" @checked(old('acak_soal', $kuis->acak_soal))>
                        Acak urutan soal
                    </label>
                    <label class="inline-flex items-center gap-2">
                        <input type="checkbox" name="acak_pilihan" value="1" @checked(old('acak_pilihan', $kuis->acak_pilihan))>
                        Acak urutan pilihan
                    </label>
                    <label class="inline-flex items-center gap-2">
                        <input type="checkbox" name="tampilkan_nilai" value="1" @checked(old('tampilkan_nilai', $kuis->tampilkan_nilai))>
                        Tampilkan nilai setelah selesai
                    </label>
                </div>
                <div class="flex justify-between">
                    <a href="{{ route('lms.kuis.show', [$kelas, $kuis]) }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali</a>
                    <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
