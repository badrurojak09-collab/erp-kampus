@extends('layouts.app')

@section('judul', $butir->exists ? 'Ubah Butir Checklist AMI' : 'Tambah Butir Checklist AMI')

@section('konten')
    <div class="max-w-3xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <form method="POST" action="{{ $butir->exists ? route('ami.checklist.update', $butir) : route('ami.checklist.store') }}" class="space-y-4">
            @csrf
            @if ($butir->exists)
                @method('PUT')
            @endif

            @include('master.partials.kesalahan-validasi')

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="periode_id" class="mb-1 block text-sm font-medium text-slate-700">Periode AMI</label>
                    <select id="periode_id" name="periode_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Bank checklist (tanpa periode)</option>
                        @foreach ($periode as $item)
                            <option value="{{ $item->id }}" @selected((string) old('periode_id', $butir->periode_id) === (string) $item->id)>{{ $item->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="kode" class="mb-1 block text-sm font-medium text-slate-700">Kode Butir</label>
                    <input id="kode" name="kode" type="text" maxlength="30" value="{{ old('kode', $butir->kode) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="urutan" class="mb-1 block text-sm font-medium text-slate-700">Urutan</label>
                    <input id="urutan" name="urutan" type="number" min="0" max="9999" value="{{ old('urutan', $butir->urutan) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="standar_id" class="mb-1 block text-sm font-medium text-slate-700">Standar Mutu</label>
                    <select id="standar_id" name="standar_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">- Tanpa standar -</option>
                        @foreach ($standar as $item)
                            <option value="{{ $item->id }}" @selected((string) old('standar_id', $butir->standar_id) === (string) $item->id)>{{ $item->kode }} - {{ $item->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="indikator_id" class="mb-1 block text-sm font-medium text-slate-700">Indikator (opsional)</label>
                    <select id="indikator_id" name="indikator_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">- Tanpa indikator -</option>
                        @foreach ($standar as $item)
                            @foreach ($item->indikator as $ind)
                                <option value="{{ $ind->id }}" @selected((string) old('indikator_id', $butir->indikator_id) === (string) $ind->id)>{{ $item->kode }}: {{ \Illuminate\Support\Str::limit($ind->pernyataan, 70) }}</option>
                            @endforeach
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label for="pertanyaan" class="mb-1 block text-sm font-medium text-slate-700">Pertanyaan / Pernyataan</label>
                <textarea id="pertanyaan" name="pertanyaan" rows="3" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('pertanyaan', $butir->pertanyaan) }}</textarea>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="jenis_jawaban" class="mb-1 block text-sm font-medium text-slate-700">Jenis Jawaban</label>
                    <select id="jenis_jawaban" name="jenis_jawaban" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        @foreach ($jenisJawaban as $kode => $label)
                            <option value="{{ $kode }}" @selected(old('jenis_jawaban', $butir->jenis_jawaban) === $kode)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="jawaban_master_id" class="mb-1 block text-sm font-medium text-slate-700">Pilihan Jawaban (untuk jenis pilihan)</label>
                    <select id="jawaban_master_id" name="jawaban_master_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">- Pilih dari master -</option>
                        @foreach ($jawaban as $kode => $label)
                            <option value="{{ \App\Models\MasterMutu::where('jenis', 'jawaban_ami')->where('kode', $kode)->value('id') }}" @selected((string) old('jawaban_master_id', $butir->jawaban_master_id) === (string) \App\Models\MasterMutu::where('jenis', 'jawaban_ami')->where('kode', $kode)->value('id'))>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="bobot" class="mb-1 block text-sm font-medium text-slate-700">Bobot</label>
                    <input id="bobot" name="bobot" type="number" min="0.01" step="0.01" required value="{{ old('bobot', $butir->bobot ?? 1) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="skala_min" class="mb-1 block text-sm font-medium text-slate-700">Skala Minimum</label>
                    <input id="skala_min" name="skala_min" type="number" min="0" max="100" value="{{ old('skala_min', $butir->skala_min) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="skala_max" class="mb-1 block text-sm font-medium text-slate-700">Skala Maksimum</label>
                    <input id="skala_max" name="skala_max" type="number" min="0" max="100" value="{{ old('skala_max', $butir->skala_max) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="satuan" class="mb-1 block text-sm font-medium text-slate-700">Satuan (untuk angka)</label>
                    <input id="satuan" name="satuan" type="text" maxlength="30" value="{{ old('satuan', $butir->satuan) }}" placeholder="%" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>

            <div>
                <label for="dasar_hukum" class="mb-1 block text-sm font-medium text-slate-700">Dasar Hukum / Rujukan</label>
                <input id="dasar_hukum" name="dasar_hukum" type="text" maxlength="2000" placeholder="contoh: Pedoman SPMI 2026" value="{{ old('dasar_hukum', $butir->dasar_hukum) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div class="flex flex-wrap gap-6">
                <input type="hidden" name="wajib_bukti" value="0">
                <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" name="wajib_bukti" value="1" @checked(old('wajib_bukti', $butir->wajib_bukti)) class="h-4 w-4 rounded border-slate-300">
                    Wajib bukti / lampiran
                </label>
                <input type="hidden" name="is_aktif" value="0">
                <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" name="is_aktif" value="1" @checked(old('is_aktif', $butir->is_aktif ?? true)) class="h-4 w-4 rounded border-slate-300">
                    Aktif
                </label>
            </div>

            <div class="flex gap-2 pt-2">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Simpan</button>
                <a href="{{ route('ami.checklist.index') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-100">Batal</a>
            </div>
        </form>
    </div>
@endsection
