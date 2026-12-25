@extends('layouts.app')

@section('judul', $mode === 'tambah' ? 'Tambah Kegiatan LKD' : 'Ubah Kegiatan LKD')

@section('konten')
    <div class="space-y-4">
        @include('master.partials.kesalahan-validasi')

        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <h2 class="text-base font-semibold text-slate-900">{{ $mode === 'tambah' ? 'Tambah Kegiatan LKD' : 'Ubah Kegiatan LKD' }}</h2>
            <p class="mt-0.5 text-xs text-slate-600 sm:text-sm">
                Isi realisasi kinerja dosen: pendidikan, penelitian, pengabdian, atau penunjang. Kegiatan yang sudah diverifikasi asesor akan terkunci.
            </p>

            @if ($mode === 'ubah' && $kegiatan->status_verifikasi !== 'belum')
                <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    Kegiatan ini sudah diverifikasi ({{ $kegiatan->label_status }}). Buka verifikasi terlebih dahulu bila perlu diubah.
                </div>
            @endif

            <form method="POST"
                  action="{{ $mode === 'tambah' ? route('bkd.lkd.store') : route('bkd.lkd.update', $kegiatan) }}"
                  class="mt-4 grid gap-4 sm:grid-cols-2">
                @csrf
                @if ($mode === 'ubah')
                    @method('PUT')
                @endif

                <div>
                    <label for="dosen_id" class="mb-1 block text-xs font-medium text-slate-600">Dosen</label>
                    @if ($hanyaDosen)
                        <input type="hidden" name="dosen_id" value="{{ $dosenTerpilih }}">
                        <input id="dosen_id" type="text" readonly
                               value="{{ $daftarDosen->firstWhere('id', (int) $dosenTerpilih)?->nama ?? '-' }}"
                               class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700">
                    @else
                        <select id="dosen_id" name="dosen_id" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            <option value="">Pilih Dosen</option>
                            @foreach ($daftarDosen as $item)
                                <option value="{{ $item->id }}" @selected((int) old('dosen_id', $dosenTerpilih) === $item->id)>
                                    {{ $item->nama }} ({{ $item->nidn }})
                                </option>
                            @endforeach
                        </select>
                    @endif
                </div>

                <div>
                    <label for="tahun_akademik_id" class="mb-1 block text-xs font-medium text-slate-600">Tahun Akademik</label>
                    <select id="tahun_akademik_id" name="tahun_akademik_id" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Pilih Tahun Akademik</option>
                        @foreach ($tahunAkademik as $item)
                            <option value="{{ $item->id }}" @selected((int) old('tahun_akademik_id', $tahunTerpilih) === $item->id)>
                                {{ $item->label }}{{ $item->is_aktif ? ' (Aktif)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="jenis" class="mb-1 block text-xs font-medium text-slate-600">Jenis Kegiatan</label>
                    <select id="jenis" name="jenis" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        @foreach ($daftarJenis as $nilai => $label)
                            <option value="{{ $nilai }}" @selected(old('jenis', $kegiatan->jenis) === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="jumlah_sks" class="mb-1 block text-xs font-medium text-slate-600">Jumlah SKS (0–24)</label>
                    <input id="jumlah_sks" name="jumlah_sks" type="number" min="0" max="24" step="0.01" required
                           value="{{ old('jumlah_sks', $kegiatan->jumlah_sks ?? 0) }}"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                </div>

                <div class="sm:col-span-2">
                    <label for="judul" class="mb-1 block text-xs font-medium text-slate-600">Judul Kegiatan</label>
                    <input id="judul" name="judul" type="text" maxlength="500" required
                           value="{{ old('judul', $kegiatan->judul) }}"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                </div>

                <div>
                    <label for="peran" class="mb-1 block text-xs font-medium text-slate-600">Peran</label>
                    <input id="peran" name="peran" type="text" maxlength="150" required
                           value="{{ old('peran', $kegiatan->peran) }}"
                           placeholder="Contoh: Ketua, Anggota, Reviewer"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                </div>

                <div class="sm:col-span-2">
                    <label for="keterangan" class="mb-1 block text-xs font-medium text-slate-600">Keterangan</label>
                    <textarea id="keterangan" name="keterangan" rows="3" maxlength="2000"
                              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">{{ old('keterangan', $kegiatan->keterangan) }}</textarea>
                </div>

                <div class="flex flex-wrap gap-2 sm:col-span-2">
                    <button type="submit" class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Simpan</button>
                    <a href="{{ route('bkd.lkd.index') }}"
                       class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Batal</a>
                </div>
            </form>
        </div>
    </div>
@endsection
