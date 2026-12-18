@extends('layouts.app')

@section('judul', $instrumen->exists ? 'Ubah Butir Instrumen' : 'Tambah Butir Instrumen')

@section('konten')
    <div class="max-w-3xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <form method="POST" action="{{ $instrumen->exists ? route('ami.instrumen.update', $instrumen) : route('ami.instrumen.store') }}" class="space-y-4">
            @csrf
            @if ($instrumen->exists)
                @method('PUT')
            @endif

            @include('master.partials.kesalahan-validasi')

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="periode_id" class="mb-1 block text-sm font-medium text-slate-700">Periode AMI</label>
                    <select id="periode_id" name="periode_id" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">- Pilih periode -</option>
                        @foreach ($periode as $item)
                            <option value="{{ $item->id }}" @selected((string) old('periode_id', $instrumen->periode_id) === (string) $item->id)>{{ $item->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="standar_id" class="mb-1 block text-sm font-medium text-slate-700">Standar Mutu</label>
                    <select id="standar_id" name="standar_id" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">- Pilih standar -</option>
                        @foreach ($standar as $item)
                            <option value="{{ $item->id }}" @selected((string) old('standar_id', $instrumen->standar_id) === (string) $item->id)>{{ $item->kode }} - {{ $item->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label for="indikator_id" class="mb-1 block text-sm font-medium text-slate-700">Indikator (opsional)</label>
                    <select id="indikator_id" name="indikator_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">- Tanpa indikator -</option>
                        @foreach ($standar as $item)
                            @foreach ($item->indikator as $indikator)
                                <option value="{{ $indikator->id }}" @selected((string) old('indikator_id', $instrumen->indikator_id) === (string) $indikator->id)>{{ $item->kode }}: {{ \Illuminate\Support\Str::limit($indikator->pernyataan, 70) }}</option>
                            @endforeach
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="unit_kerja_id" class="mb-1 block text-sm font-medium text-slate-700">Unit Kerja yang Diaudit</label>
                    <select id="unit_kerja_id" name="unit_kerja_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">- Pilih unit -</option>
                        @foreach ($unitKerja as $item)
                            <option value="{{ $item->id }}" @selected((string) old('unit_kerja_id', $instrumen->unit_kerja_id) === (string) $item->id)>{{ $item->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="prodi_id" class="mb-1 block text-sm font-medium text-slate-700">Program Studi</label>
                    <select id="prodi_id" name="prodi_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">- Pilih prodi -</option>
                        @foreach ($prodi as $item)
                            <option value="{{ $item->id }}" @selected((string) old('prodi_id', $instrumen->prodi_id) === (string) $item->id)>{{ $item->nama_lengkap }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label for="pertanyaan" class="mb-1 block text-sm font-medium text-slate-700">Pertanyaan / Pernyataan Checklist</label>
                <textarea id="pertanyaan" name="pertanyaan" rows="3" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('pertanyaan', $instrumen->pertanyaan) }}</textarea>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="bobot" class="mb-1 block text-sm font-medium text-slate-700">Bobot</label>
                    <input id="bobot" name="bobot" type="number" min="0.01" step="0.01" value="{{ old('bobot', $instrumen->bobot ?? 1) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="sm:col-span-2">
                    <label for="jawaban" class="mb-1 block text-sm font-medium text-slate-700">Jawaban</label>
                    <select id="jawaban" name="jawaban" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Belum diisi</option>
                        @foreach (\App\Models\AmiInstrumen::opsiJawaban() as $nilai => $label)
                            <option value="{{ $nilai }}" @selected(old('jawaban', $instrumen->jawaban) === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label for="temuan" class="mb-1 block text-sm font-medium text-slate-700">Temuan (opsional)</label>
                <textarea id="temuan" name="temuan" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('temuan', $instrumen->temuan) }}</textarea>
            </div>

            <div>
                <label for="catatan" class="mb-1 block text-sm font-medium text-slate-700">Catatan</label>
                <textarea id="catatan" name="catatan" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('catatan', $instrumen->catatan) }}</textarea>
            </div>

            <div>
                <label for="dasar_hukum" class="mb-1 block text-sm font-medium text-slate-700">Dasar Hukum / Rujukan</label>
                <input id="dasar_hukum" name="dasar_hukum" type="text" maxlength="2000" placeholder="contoh: Pedoman SPMI 2026; IAPS 5.1" value="{{ old('dasar_hukum', $instrumen->dasar_hukum) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div class="flex gap-2 pt-2">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Simpan</button>
                <a href="{{ route('ami.instrumen.index') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-100">Batal</a>
            </div>
        </form>
    </div>
@endsection
