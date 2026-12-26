@extends('layouts.app')

@section('judul', $item->id ? 'Ubah RPS' : 'Tambah RPS')

@section('konten')
    <div class="mx-auto max-w-5xl space-y-5">
        <div class="poles-card poles-card-pad">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="poles-heading-md">{{ $item->id ? 'Ubah RPS' : 'Tambah RPS' }}</h2>
                    <p class="mt-1 text-sm poles-body">Lengkapi identitas RPS dan daftar pertemuan mingguan.</p>
                </div>
                <a href="{{ route('obe.rps.index') }}" class="poles-btn poles-btn-secondary">Kembali</a>
            </div>

            @if (session('sukses'))
                <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    {{ session('sukses') }}
                </div>
            @endif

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
                  action="{{ $item->id ? route('obe.rps.update', $item) : route('obe.rps.store') }}"
                  class="mt-5 space-y-4">
                @csrf
                @if ($item->id)
                    @method('PUT')
                @endif

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="kelas_id" class="mb-1 block text-sm font-medium" style="color: var(--poles-ink)">Kelas</label>
                        <select id="kelas_id" name="kelas_id"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[var(--tema-utama)] focus:outline-none focus:ring-2 focus:ring-[var(--tema-utama)]/20">
                            <option value="">Pilih kelas (opsional)</option>
                            @foreach ($daftarKelas as $kelas)
                                <option value="{{ $kelas->id }}" @selected(old('kelas_id', $item->kelas_id) == $kelas->id)>
                                    {{ $kelas->mataKuliah?->kode }} &mdash; {{ $kelas->kode_kelas }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="mata_kuliah_id" class="mb-1 block text-sm font-medium" style="color: var(--poles-ink)">Mata Kuliah</label>
                        <select id="mata_kuliah_id" name="mata_kuliah_id"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[var(--tema-utama)] focus:outline-none focus:ring-2 focus:ring-[var(--tema-utama)]/20">
                            <option value="">Pilih mata kuliah (opsional)</option>
                            @foreach ($daftarMk as $mk)
                                <option value="{{ $mk->id }}" @selected(old('mata_kuliah_id', $item->mata_kuliah_id) == $mk->id)>
                                    {{ $mk->kode }} &mdash; {{ $mk->nama }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label for="judul" class="mb-1 block text-sm font-medium" style="color: var(--poles-ink)">Judul</label>
                    <input id="judul" name="judul" type="text" value="{{ old('judul', $item->judul) }}" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[var(--tema-utama)] focus:outline-none focus:ring-2 focus:ring-[var(--tema-utama)]/20">
                </div>

                <div>
                    <label for="deskripsi" class="mb-1 block text-sm font-medium" style="color: var(--poles-ink)">Deskripsi</label>
                    <textarea id="deskripsi" name="deskripsi" rows="4"
                              class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[var(--tema-utama)] focus:outline-none focus:ring-2 focus:ring-[var(--tema-utama)]/20">{{ old('deskripsi', $item->deskripsi) }}</textarea>
                </div>

                <div>
                    <label for="referensi" class="mb-1 block text-sm font-medium" style="color: var(--poles-ink)">Referensi</label>
                    <textarea id="referensi" name="referensi" rows="3"
                              class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[var(--tema-utama)] focus:outline-none focus:ring-2 focus:ring-[var(--tema-utama)]/20">{{ old('referensi', $item->referensi) }}</textarea>
                </div>

                <div class="flex justify-end gap-2">
                    <a href="{{ route('obe.rps.index') }}" class="poles-btn poles-btn-secondary">Batal</a>
                    <button type="submit" class="poles-btn poles-btn-primary">Simpan RPS</button>
                </div>
            </form>

            @if ($item->id)
                <div class="mt-8 space-y-5">
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5">
                        <h3 class="text-sm font-semibold text-slate-900">Tambah Pertemuan</h3>
                        <form method="POST" action="{{ route('obe.rps.pertemuan.store', $item) }}" class="mt-3 grid gap-3 md:grid-cols-3">
                            @csrf
                            <input name="minggu" type="number" min="1" placeholder="Minggu" required class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <select name="sub_cpmk_id" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <option value="">Sub-CPMK (opsional)</option>
                                @foreach ($daftarSub as $sub)
                                    <option value="{{ $sub->id }}">{{ $sub->kode }} &mdash; {{ $sub->cpmk?->kode }}</option>
                                @endforeach
                            </select>
                            <input name="materi" placeholder="Materi" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <input name="metode" placeholder="Metode" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <input name="bentuk_penilaian" placeholder="Bentuk penilaian" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <input name="bobot" type="number" step="0.01" placeholder="Bobot" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <input name="urutan" type="number" min="0" placeholder="Urutan" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <button type="submit" class="poles-btn poles-btn-primary" style="min-height:40px;">Tambah Pertemuan</button>
                        </form>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="tabel-kartu min-w-full divide-y divide-slate-200 text-sm">
                            <thead class="bg-slate-50">
                                <tr>
                                    <th class="px-4 py-3 text-left font-semibold text-slate-700">Minggu</th>
                                    <th class="px-4 py-3 text-left font-semibold text-slate-700">Sub-CPMK</th>
                                    <th class="px-4 py-3 text-left font-semibold text-slate-700">Materi</th>
                                    <th class="px-4 py-3 text-left font-semibold text-slate-700">Metode</th>
                                    <th class="px-4 py-3 text-left font-semibold text-slate-700">Penilaian</th>
                                    <th class="px-4 py-3 text-left font-semibold text-slate-700">Bobot</th>
                                    <th class="px-4 py-3 text-left font-semibold text-slate-700">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse ($item->pertemuan as $pertemuan)
                                    <tr>
                                        <td class="px-4 py-3 font-medium text-slate-900">{{ $pertemuan->minggu }}</td>
                                        <td class="px-4 py-3 text-slate-700">{{ $pertemuan->subCpmk?->kode ?? '-' }}</td>
                                        <td class="px-4 py-3 text-slate-700">{{ $pertemuan->materi }}</td>
                                        <td class="px-4 py-3 text-slate-700">{{ $pertemuan->metode }}</td>
                                        <td class="px-4 py-3 text-slate-700">{{ $pertemuan->bentuk_penilaian }}</td>
                                        <td class="px-4 py-3 text-slate-700">{{ $pertemuan->bobot }}</td>
                                        <td class="px-4 py-3">
                                            <form method="POST" action="{{ route('obe.rps.pertemuan.destroy', $pertemuan) }}"
                                                  onsubmit="return confirm('Hapus pertemuan ini?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="poles-btn" style="min-height:32px;padding:4px 12px;font-size:12px;border-color:#fecaca;color:#b91c1c;background:#fff;">
                                                    Hapus
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="px-4 py-6 text-center text-sm text-slate-500">
                                            Belum ada pertemuan. Tambahkan pertemuan pertama.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection
