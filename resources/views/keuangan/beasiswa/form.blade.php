@extends('layouts.app')

@section('judul', $beasiswa->exists ? 'Ubah Beasiswa' : 'Tambah Beasiswa')

@section('konten')
    <div class="max-w-3xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <form method="POST"
              action="{{ $beasiswa->exists ? route('keuangan.beasiswa.update', $beasiswa) : route('keuangan.beasiswa.store') }}"
              class="space-y-4">
            @csrf
            @if ($beasiswa->exists)
                @method('PUT')
            @endif

            @include('master.partials.kesalahan-validasi')

            <div>
                <label for="nama" class="mb-1 block text-sm font-medium text-slate-700">Nama Beasiswa</label>
                <input id="nama" name="nama" type="text" maxlength="100" required
                       value="{{ old('nama', $beasiswa->nama) }}"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="jenis_potongan" class="mb-1 block text-sm font-medium text-slate-700">Jenis Potongan</label>
                    <select id="jenis_potongan" name="jenis_potongan" required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        @foreach (\App\Models\Beasiswa::JENIS_POTONGAN as $nilai => $label)
                            <option value="{{ $nilai }}" @selected(old('jenis_potongan', $beasiswa->jenis_potongan) === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="nilai" class="mb-1 block text-sm font-medium text-slate-700">Nilai</label>
                    <input id="nilai" name="nilai" type="number" step="0.01" min="0" required
                           value="{{ old('nilai', (float) ($beasiswa->nilai ?? 0)) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="tahun_akademik_id" class="mb-1 block text-sm font-medium text-slate-700">Berlaku</label>
                    <select id="tahun_akademik_id" name="tahun_akademik_id" required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        @foreach ($tahunAkademik as $tahun)
                            <option value="{{ $tahun->id }}" @selected((int) old('tahun_akademik_id', $beasiswa->tahun_akademik_id) === $tahun->id)>{{ $tahun->label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <label class="flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" name="is_aktif" value="1" class="rounded border-slate-300"
                       @checked(old('is_aktif', $beasiswa->is_aktif ?? true))>
                Aktif
            </label>

            <div>
                <label for="mahasiswa" class="mb-1 block text-sm font-medium text-slate-700">Penerima Beasiswa</label>
                <select id="mahasiswa" name="mahasiswa[]" multiple size="10"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    @foreach ($mahasiswa as $item)
                        <option value="{{ $item->id }}" @selected(in_array($item->id, old('mahasiswa', $terpilih), true))>
                            {{ $item->nim }} - {{ $item->nama }} ({{ $item->prodi?->nama }})
                        </option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-slate-500">Tahan Ctrl (Windows) atau Command (Mac) untuk memilih lebih dari satu.</p>
            </div>

            <div class="flex gap-2">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Simpan</button>
                <a href="{{ route('keuangan.beasiswa.index') }}"
                   class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-100">Batal</a>
            </div>
        </form>
    </div>
@endsection
