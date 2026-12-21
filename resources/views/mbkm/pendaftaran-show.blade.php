@extends('layouts.app')

@section('judul', 'Detail Pendaftaran MBKM')

@section('konten')
    <div class="space-y-5">
        @include('partials.dokumen-pratinjau')

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-indigo-600">Pendaftaran MBKM</p>
                    <h2 class="mt-1 text-lg font-semibold text-slate-900">{{ $pendaftar->program?->nama }}</h2>
                    <p class="text-sm text-slate-500">
                        {{ $pendaftar->mahasiswa?->nama }} &middot; {{ $pendaftar->mahasiswa?->nim }} &middot; {{ $pendaftar->mahasiswa?->prodi?->nama }}
                    </p>
                    <p class="text-xs text-slate-500">
                        {{ $pendaftar->program?->label_jenis }} &middot; {{ $pendaftar->program?->mitra ?? '-' }} &middot; {{ $pendaftar->program?->tahunAkademik?->label }}
                        &middot; Pembimbing: {{ $pendaftar->dosenPembimbing?->nama ?? '-' }}
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span @class([
                        'rounded-full px-2.5 py-1 text-xs font-semibold',
                        'bg-emerald-100 text-emerald-800' => in_array($pendaftar->status, ['berjalan', 'selesai'], true),
                        'bg-sky-100 text-sky-800' => $pendaftar->status === 'diterima',
                        'bg-slate-100 text-slate-700' => $pendaftar->status === 'diajukan',
                        'bg-rose-100 text-rose-800' => in_array($pendaftar->status, ['ditolak', 'batal'], true),
                    ])>{{ $pendaftar->label_status }}</span>
                    <a href="{{ route('mbkm.index') }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali</a>
                </div>
            </div>

            @if ($pendaftar->catatan)
                <p class="mt-4 rounded-lg bg-slate-50 px-4 py-3 text-sm text-slate-700"><strong>Catatan:</strong> {{ $pendaftar->catatan }}</p>
            @endif

            @if ($pendaftar->token_verifikasi)
                <div class="mt-4 flex flex-wrap gap-2">
                    <a href="{{ route('mbkm.surat.cetak', $pendaftar) }}" target="_blank" class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700">Cetak Surat Keterangan</a>
                    <a href="{{ route('mbkm.surat.pdf', $pendaftar) }}" class="rounded-lg border border-indigo-200 bg-white px-3 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-50">Unduh PDF</a>
                </div>
            @endif
        </div>

        @include('master.partials.kesalahan-validasi')

        @if ($bisaKelola)
            <div class="grid gap-4 lg:grid-cols-3">
                @if ($pendaftar->status === 'diajukan')
                    <form method="POST" action="{{ route('mbkm.terima', $pendaftar) }}" class="rounded-2xl border border-emerald-200 bg-white p-5 shadow-sm">
                        @csrf
                        <h3 class="text-sm font-semibold text-slate-900">Terima Pendaftar</h3>
                        <label for="dosen_pembimbing_id" class="mt-2 mb-1 block text-xs font-medium text-slate-600">Dosen Pembimbing</label>
                        <select id="dosen_pembimbing_id" name="dosen_pembimbing_id" class="w-full rounded-lg border border-slate-300 bg-white px-2 py-2 text-sm">
                            <option value="">- Pilih nanti -</option>
                            @foreach ($daftarDosen as $dosen)
                                <option value="{{ $dosen->id }}" @selected((int) old('dosen_pembimbing_id', $pendaftar->dosen_pembimbing_id) === $dosen->id)>{{ $dosen->nama }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="mt-3 rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">Terima</button>
                    </form>
                @endif

                @if (in_array($pendaftar->status, ['diajukan', 'diterima'], true))
                    <form method="POST" action="{{ route('mbkm.tolak', $pendaftar) }}" class="rounded-2xl border border-rose-200 bg-white p-5 shadow-sm">
                        @csrf
                        <h3 class="text-sm font-semibold text-slate-900">Tolak Pendaftaran</h3>
                        <label for="catatan_tolak" class="mt-2 mb-1 block text-xs font-medium text-slate-600">Alasan (wajib)</label>
                        <textarea id="catatan_tolak" name="catatan" rows="2" required minlength="3" maxlength="2000" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                        <button type="submit" class="mt-3 rounded-lg border border-rose-300 px-4 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-50">Tolak</button>
                    </form>
                @endif

                @if ($pendaftar->status === 'diterima')
                    <form method="POST" action="{{ route('mbkm.mulai', $pendaftar) }}" class="rounded-2xl border border-sky-200 bg-white p-5 shadow-sm">
                        @csrf
                        <h3 class="text-sm font-semibold text-slate-900">Mulai Kegiatan</h3>
                        <p class="mt-1 text-xs text-slate-500">Ubah status menjadi berjalan agar mahasiswa dapat mengisi aktivitas.</p>
                        <button type="submit" class="mt-3 rounded-lg bg-sky-600 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-700">Mulai Berjalan</button>
                    </form>
                @endif
            </div>

            @if (in_array($pendaftar->status, ['diterima', 'berjalan', 'selesai'], true))
                <form method="POST" action="{{ route('mbkm.konversi.store', $pendaftar) }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    @csrf
                    <h3 class="text-sm font-semibold text-slate-900">Tambah Konversi Mata Kuliah</h3>
                    <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <div class="sm:col-span-2">
                            <label for="mata_kuliah_id" class="mb-1 block text-xs font-medium text-slate-600">Mata Kuliah</label>
                            <select id="mata_kuliah_id" name="mata_kuliah_id" required class="w-full rounded-lg border border-slate-300 bg-white px-2 py-2 text-sm">
                                @foreach ($mataKuliah as $mk)
                                    <option value="{{ $mk->id }}" @selected((int) old('mata_kuliah_id') === $mk->id)>{{ $mk->kode }} - {{ $mk->nama }} ({{ $mk->sks }} SKS)</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="kelas_id" class="mb-1 block text-xs font-medium text-slate-600">Kelas (opsional)</label>
                            <select id="kelas_id" name="kelas_id" class="w-full rounded-lg border border-slate-300 bg-white px-2 py-2 text-sm">
                                <option value="">-</option>
                                @foreach ($kelas as $kls)
                                    <option value="{{ $kls->id }}" @selected((int) old('kelas_id') === $kls->id)>{{ $kls->mataKuliah?->kode }} - {{ $kls->kode_kelas }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="sks" class="mb-1 block text-xs font-medium text-slate-600">SKS</label>
                            <input id="sks" name="sks" type="number" min="1" max="30" value="{{ old('sks') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label for="nilai_angka" class="mb-1 block text-xs font-medium text-slate-600">Nilai Angka (opsional)</label>
                            <input id="nilai_angka" name="nilai_angka" type="number" step="0.01" min="0" max="100" value="{{ old('nilai_angka') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    </div>
                    <button type="submit" class="mt-3 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Tambah Konversi</button>
                </form>
            @endif
        @endif

        @if ($bisaIsiAktivitas && $pendaftar->status === 'berjalan')
            <form method="POST" action="{{ route('mbkm.aktivitas.store', $pendaftar) }}" enctype="multipart/form-data" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                @csrf
                <h3 class="text-sm font-semibold text-slate-900">Tambah Aktivitas MBKM</h3>
                <div class="mt-3 grid gap-3 sm:grid-cols-2">
                    <div>
                        <label for="tanggal" class="mb-1 block text-xs font-medium text-slate-600">Tanggal</label>
                        <input id="tanggal" name="tanggal" type="date" required value="{{ old('tanggal', now()->toDateString()) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="judul" class="mb-1 block text-xs font-medium text-slate-600">Judul Aktivitas</label>
                        <input id="judul" name="judul" type="text" required maxlength="255" value="{{ old('judul') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="deskripsi" class="mb-1 block text-xs font-medium text-slate-600">Deskripsi</label>
                        <textarea id="deskripsi" name="deskripsi" rows="2" maxlength="3000" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('deskripsi') }}</textarea>
                    </div>
                    <div>
                        <label for="file_bukti" class="mb-1 block text-xs font-medium text-slate-600">File Bukti (PDF/Gambar/DOC, maks 4 MB)</label>
                        <input id="file_bukti" name="file_bukti" type="file" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
                <button type="submit" class="mt-3 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Simpan Aktivitas</button>
            </form>
        @endif

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                <h3 class="text-sm font-semibold text-slate-900">Aktivitas</h3>
                @if ($pendaftar->status === 'berjalan' && ($bisaBimbing || $bisaKelola))
                    <form method="POST" action="{{ route('mbkm.selesai', $pendaftar) }}">
                        @csrf
                        <button type="submit" class="rounded-lg border border-emerald-300 px-3 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-50">Tandai Selesai</button>
                    </form>
                @endif
            </div>
            <div class="divide-y divide-slate-100">
                @forelse ($pendaftar->aktivitas as $aktivitas)
                    <div class="px-5 py-4 text-sm">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="font-medium text-slate-800">{{ $aktivitas->judul }}</p>
                            <span class="text-xs text-slate-500">{{ $aktivitas->tanggal?->format('d/m/Y') }}</span>
                        </div>
                        @if ($aktivitas->deskripsi)
                            <p class="mt-1 text-slate-600">{{ $aktivitas->deskripsi }}</p>
                        @endif
                        @if ($aktivitas->file_bukti)
                            <p class="mt-1"><a href="{{ asset('uploads/'.$aktivitas->file_bukti) }}" target="_blank" class="text-xs font-medium text-indigo-700 hover:underline">Lihat file bukti</a></p>
                        @endif
                        @if ($aktivitas->catatan_dosen)
                            <p class="mt-2 rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-700"><strong>Catatan dosen:</strong> {{ $aktivitas->catatan_dosen }}</p>
                        @endif
                        @if ($bisaBimbing)
                            <form method="POST" action="{{ route('mbkm.aktivitas.catatan', $aktivitas) }}" class="mt-2 flex flex-wrap items-end gap-2">
                                @csrf
                                <div class="min-w-0 flex-1">
                                    <label for="catatan_dosen_{{ $aktivitas->id }}" class="sr-only">Catatan dosen</label>
                                    <input id="catatan_dosen_{{ $aktivitas->id }}" name="catatan_dosen" type="text" maxlength="2000" required placeholder="Tulis catatan dosen" value="{{ old('catatan_dosen', $aktivitas->catatan_dosen) }}" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
                                </div>
                                <button type="submit" class="rounded-lg bg-slate-800 px-3 py-1.5 text-xs font-medium text-white hover:bg-slate-700">Simpan Catatan</button>
                            </form>
                        @endif
                    </div>
                @empty
                    <p class="px-5 py-8 text-center text-sm text-slate-500">Belum ada aktivitas.</p>
                @endforelse
            </div>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-5 py-4">
                <h3 class="text-sm font-semibold text-slate-900">Konversi Nilai</h3>
                <p class="text-xs text-slate-500">Nilai yang disahkan admin akademik masuk ke KHS dan transkrip mahasiswa.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Mata Kuliah</th>
                            <th class="px-5 py-3">SKS</th>
                            <th class="px-5 py-3">Nilai</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($pendaftar->konversi as $konversi)
                            <tr>
                                <td class="px-5 py-3">
                                    <p class="font-medium text-slate-800">{{ $konversi->mataKuliah?->nama ?? '-' }}</p>
                                    <p class="text-xs text-slate-500">{{ $konversi->mataKuliah?->kode }}{{ $konversi->kelas ? ' · Kelas '.$konversi->kelas->kode_kelas : '' }}</p>
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ $konversi->sks }}</td>
                                <td class="px-5 py-3 text-slate-600">
                                    {{ $konversi->nilai_angka !== null ? number_format($konversi->nilai_angka, 2, ',', '.') : '-' }}
                                    {{ $konversi->nilai_huruf ? '('.$konversi->nilai_huruf.')' : '' }}
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ $konversi->label_status }}</td>
                                <td class="px-5 py-3 text-right">
                                    @if ($konversi->status === 'diajukan')
                                        <div class="flex flex-wrap items-start justify-end gap-2">
                                            @if ($bisaBimbing)
                                                <form method="POST" action="{{ route('mbkm.konversi.nilai', $konversi) }}" class="flex flex-wrap items-center gap-1">
                                                    @csrf
                                                    <input name="nilai_angka" type="number" step="0.01" min="0" max="100" required value="{{ old('nilai_angka', $konversi->nilai_angka) }}" class="w-20 rounded-lg border border-slate-300 px-2 py-1 text-xs" aria-label="Nilai angka">
                                                    <button type="submit" class="rounded-lg border border-indigo-200 px-2 py-1 text-xs font-medium text-indigo-700 hover:bg-indigo-50">Simpan Nilai</button>
                                                </form>
                                            @endif
                                            @if ($bisaKelola)
                                                <form method="POST" action="{{ route('mbkm.konversi.sahkan', $konversi) }}">
                                                    @csrf
                                                    <button type="submit" class="rounded-lg bg-emerald-600 px-2 py-1 text-xs font-semibold text-white hover:bg-emerald-700">Sahkan</button>
                                                </form>
                                                <form method="POST" action="{{ route('mbkm.konversi.tolak', $konversi) }}">
                                                    @csrf
                                                    <button type="submit" class="rounded-lg border border-rose-200 px-2 py-1 text-xs font-medium text-rose-700 hover:bg-rose-50">Tolak</button>
                                                </form>
                                            @endif
                                        </div>
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-5 py-8 text-center text-slate-500">Belum ada konversi.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
