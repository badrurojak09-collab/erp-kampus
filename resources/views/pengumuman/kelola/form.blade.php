@extends('layouts.app')

@section('judul', $pengumuman->exists ? 'Ubah Pengumuman' : 'Tambah Pengumuman')

@section('konten')
    <div class="max-w-3xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <form method="POST" action="{{ $pengumuman->exists ? route('pengumuman.kelola.update', $pengumuman) : route('pengumuman.kelola.store') }}" class="space-y-4">
            @csrf
            @if ($pengumuman->exists)
                @method('PUT')
            @endif

            @include('master.partials.kesalahan-validasi')

            <div>
                <label for="judul" class="mb-1 block text-sm font-medium text-slate-700">Judul</label>
                <input id="judul" name="judul" type="text" maxlength="200" required value="{{ old('judul', $pengumuman->judul) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div>
                <label for="isi" class="mb-1 block text-sm font-medium text-slate-700">Isi</label>
                <textarea id="isi" name="isi" rows="6" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('isi', $pengumuman->isi) }}</textarea>
            </div>

            <div class="space-y-4 rounded-xl border border-slate-200 bg-slate-50 p-4">
                <div>
                    <p class="text-sm font-semibold text-slate-800">Target Pembaca</p>
                    <p class="text-xs text-slate-500">Pilih satu atau lebih target. Bila memilih seluruh institusi, pengumuman tampil di halaman publik.</p>
                </div>

                <label class="flex items-start gap-2 text-sm text-slate-700">
                    <input type="checkbox" name="semua" value="1" @checked($terpilih['semua']) class="mt-0.5 h-4 w-4 rounded border-slate-300 text-indigo-600">
                    <span>
                        <span class="font-medium">Seluruh Institusi</span>
                        <span class="block text-xs text-slate-500">Untuk semua pengguna dan tampil di pengumuman kampus pada landing page.</span>
                    </span>
                </label>

                @if ($fakultas->isNotEmpty())
                    <div>
                        <p class="mb-2 text-sm font-medium text-slate-700">Fakultas</p>
                        <div class="grid gap-2 sm:grid-cols-2">
                            @foreach ($fakultas as $item)
                                <label class="flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700">
                                    <input type="checkbox" name="fakultas_ids[]" value="{{ $item->id }}" @checked(in_array($item->id, $terpilih['fakultas_ids'], true)) class="h-4 w-4 rounded border-slate-300 text-indigo-600">
                                    {{ $item->nama }}
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div>
                    <p class="mb-2 text-sm font-medium text-slate-700">Program Studi</p>
                    <div class="grid gap-2 sm:grid-cols-2">
                        @forelse ($prodi as $item)
                            <label class="flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700">
                                <input type="checkbox" name="prodi_ids[]" value="{{ $item->id }}" @checked(in_array($item->id, $terpilih['prodi_ids'], true)) class="h-4 w-4 rounded border-slate-300 text-indigo-600">
                                {{ $item->nama_lengkap }}
                            </label>
                        @empty
                            <p class="text-xs text-slate-500">Belum ada program studi.</p>
                        @endforelse
                    </div>
                </div>

                <div>
                    <p class="mb-2 text-sm font-medium text-slate-700">Kelas</p>
                    <div class="grid max-h-48 gap-2 overflow-y-auto sm:grid-cols-2">
                        @forelse ($kelas as $item)
                            <label class="flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700">
                                <input type="checkbox" name="kelas_ids[]" value="{{ $item->id }}" @checked(in_array($item->id, $terpilih['kelas_ids'], true)) class="h-4 w-4 rounded border-slate-300 text-indigo-600">
                                <span>
                                    {{ $item->label_target }}
                                    <span class="block text-xs text-slate-500">{{ $item->tahunAkademik?->label }}</span>
                                </span>
                            </label>
                        @empty
                            <p class="text-xs text-slate-500">Belum ada kelas.</p>
                        @endforelse
                    </div>
                </div>

                <div class="max-w-xs">
                    <label for="target_peran" class="mb-1 block text-sm font-medium text-slate-700">Peran Tertentu (opsional)</label>
                    <select id="target_peran" name="target_peran" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">-</option>
                        @foreach ($daftarPeran as $nilai => $label)
                            <option value="{{ $nilai }}" @selected(old('target_peran', $pengumuman->target_peran) === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="tanggal_mulai" class="mb-1 block text-sm font-medium text-slate-700">Tanggal Mulai</label>
                    <input id="tanggal_mulai" name="tanggal_mulai" type="date" required value="{{ old('tanggal_mulai', $pengumuman->tanggal_mulai?->format('Y-m-d') ?? now()->toDateString()) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="tanggal_berakhir" class="mb-1 block text-sm font-medium text-slate-700">Tanggal Berakhir</label>
                    <input id="tanggal_berakhir" name="tanggal_berakhir" type="date" required value="{{ old('tanggal_berakhir', $pengumuman->tanggal_berakhir?->format('Y-m-d') ?? now()->addWeek()->toDateString()) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="status" class="mb-1 block text-sm font-medium text-slate-700">Status</label>
                    <select id="status" name="status" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        @foreach (\App\Models\Pengumuman::STATUS as $nilai => $label)
                            <option value="{{ $nilai }}" @selected(old('status', $pengumuman->status ?? 'draf') === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="flex gap-2">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Simpan</button>
                <a href="{{ route('pengumuman.kelola.index') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-100">Batal</a>
            </div>
        </form>
    </div>
@endsection
