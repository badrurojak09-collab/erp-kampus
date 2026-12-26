@extends('layouts.app')

@section('judul', 'Detail Perwalian')

@section('konten')
    <div class="space-y-5">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 class="text-lg font-semibold text-slate-900">{{ $mahasiswa->nama }}</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        {{ $mahasiswa->nim }} &middot; {{ $mahasiswa->prodi?->nama }} &middot; Dosen Wali: {{ $mahasiswa->dosenWali?->nama }}
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('perwalian.pdf', $mahasiswa) }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">PDF</a>
                    <a href="{{ route('perwalian.index') }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali</a>
                </div>
            </div>

            <div class="mt-4 grid gap-3 sm:grid-cols-4">
                <div class="rounded-xl border border-slate-100 bg-slate-50 p-3 text-sm">
                    <p class="text-slate-500">IPK</p>
                    <p class="text-lg font-semibold text-slate-900">{{ $ringkasan['ipk'] ?? '-' }}</p>
                </div>
                <div class="rounded-xl border border-slate-100 bg-slate-50 p-3 text-sm">
                    <p class="text-slate-500">SKS Lulus</p>
                    <p class="text-lg font-semibold text-slate-900">{{ $ringkasan['sks'] }}</p>
                </div>
                <div class="rounded-xl border border-slate-100 bg-slate-50 p-3 text-sm">
                    <p class="text-slate-500">Kehadiran</p>
                    <p class="text-lg font-semibold text-slate-900">{{ $ringkasan['kehadiran'] === null ? '-' : $ringkasan['kehadiran'].'%' }}</p>
                </div>
                <div class="rounded-xl border border-slate-100 bg-slate-50 p-3 text-sm">
                    <p class="text-slate-500">Catatan Terbuka</p>
                    <p class="text-lg font-semibold text-slate-900">{{ $ringkasan['catatan_terbuka'] }}</p>
                </div>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h3 class="text-sm font-semibold text-slate-900">Tambah Catatan</h3>
            <form method="POST" action="{{ route('perwalian.catatan.store', $mahasiswa) }}" class="mt-3 space-y-3">
                @csrf
                <div class="grid gap-3 sm:grid-cols-3">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-700">Tanggal</label>
                        <input type="date" name="tanggal" value="{{ now()->toDateString() }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-700">Jenis</label>
                        <select name="jenis" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @foreach (\App\Models\CatatanPerwalian::JENIS as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-700">Status</label>
                        <select name="status_tindak_lanjut" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @foreach (\App\Models\CatatanPerwalian::STATUS as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-700">Judul</label>
                    <input type="text" name="judul" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-700">Isi</label>
                    <textarea name="isi" rows="4" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-700">Tindak Lanjut</label>
                    <textarea name="tindak_lanjut" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                </div>
                <div class="flex flex-wrap items-center gap-4">
                    <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                        <input type="checkbox" name="is_pertemuan" value="1" class="rounded border-slate-300">
                        Pertemuan perwalian
                    </label>
                    <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                        <input type="checkbox" name="mahasiswa_hadir" value="1" class="rounded border-slate-300">
                        Mahasiswa hadir
                    </label>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-700">Hasil Pertemuan</label>
                    <textarea name="hasil_pertemuan" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                </div>
                <div>
                    <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Simpan Catatan</button>
                </div>
            </form>
        </div>

        <div class="space-y-4">
            @forelse ($catatan as $item)
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <p class="text-sm font-semibold text-slate-900">{{ $item->judul }}</p>
                            <p class="text-xs text-slate-500">
                                {{ $item->tanggal?->format('d/m/Y') }} &middot; {{ $item->label_jenis }} &middot; {{ $item->label_status }}
                                @if ($item->is_pertemuan) &middot; Pertemuan @endif
                            </p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            @if ($item->status_tindak_lanjut !== 'selesai')
                                <form method="POST" action="{{ route('perwalian.catatan.tutup', $item) }}">
                                    @csrf
                                    <button type="submit" class="rounded-lg border border-emerald-200 px-3 py-1.5 text-xs font-medium text-emerald-700 hover:bg-emerald-50">Tutup</button>
                                </form>
                            @endif
                        </div>
                    </div>
                    <p class="mt-3 text-sm text-slate-700">{{ $item->isi }}</p>
                    @if ($item->tindak_lanjut)
                        <p class="mt-2 text-sm text-slate-600"><span class="font-medium">Tindak lanjut:</span> {{ $item->tindak_lanjut }}</p>
                    @endif
                    @if ($item->is_pertemuan)
                        <p class="mt-2 text-sm text-slate-600">
                            <span class="font-medium">Kehadiran mahasiswa:</span> {{ $item->mahasiswa_hadir ? 'Hadir' : 'Tidak hadir' }}
                        </p>
                        @if ($item->hasil_pertemuan)
                            <p class="mt-1 text-sm text-slate-600"><span class="font-medium">Hasil:</span> {{ $item->hasil_pertemuan }}</p>
                        @endif
                    @endif
                    @if ($item->tanggapan_mahasiswa)
                        <div class="mt-3 rounded-xl border border-slate-100 bg-slate-50 p-3 text-sm">
                            <p class="font-medium text-slate-700">Tanggapan mahasiswa</p>
                            <p class="text-slate-600">{{ $item->tanggapan_mahasiswa }}</p>
                        </div>
                    @endif
                </div>
            @empty
                <div class="rounded-2xl border border-slate-200 bg-white p-6 text-sm text-slate-500">Belum ada catatan.</div>
            @endforelse
        </div>
    </div>
@endsection
