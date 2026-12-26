@extends('layouts.app')

@section('judul', 'Detail Skripsi')

@section('konten')
    <div class="space-y-5">
        @include('partials.dokumen-pratinjau')

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-wide text-indigo-600">Skripsi / Tugas Akhir</p>
                    <h2 class="mt-1 text-lg font-semibold text-slate-900">{{ $skripsi->mahasiswa?->nama }}</h2>
                    <p class="text-sm text-slate-500">
                        {{ $skripsi->mahasiswa?->nim }} &middot; {{ $skripsi->mahasiswa?->prodi?->nama }}
                        &middot; {{ $skripsi->tahunAkademik?->label }}
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span @class([
                        'rounded-full px-2.5 py-1 text-xs font-semibold',
                        'bg-slate-100 text-slate-700' => in_array($skripsi->status, ['diajukan', 'disetujui_judul'], true),
                        'bg-sky-100 text-sky-800' => in_array($skripsi->status, ['bimbingan', 'siap_sidang', 'sidang'], true),
                        'bg-amber-100 text-amber-800' => $skripsi->status === 'revisi',
                        'bg-emerald-100 text-emerald-800' => $skripsi->status === 'selesai',
                        'bg-rose-100 text-rose-800' => $skripsi->status === 'ditolak',
                    ])>{{ $skripsi->label_status }}</span>
                    <a href="{{ route('skripsi.index') }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali</a>
                </div>
            </div>

            <div class="mt-5 space-y-2 text-sm text-slate-700">
                <p><span class="font-medium text-slate-500">Judul:</span> {{ $skripsi->judul }}</p>
                @if ($skripsi->judul_en)
                    <p><span class="font-medium text-slate-500">Judul (EN):</span> {{ $skripsi->judul_en }}</p>
                @endif
                @if ($skripsi->bidang)
                    <p><span class="font-medium text-slate-500">Bidang:</span> {{ $skripsi->bidang }}</p>
                @endif
                @if ($skripsi->catatan)
                    <p><span class="font-medium text-slate-500">Catatan:</span> {{ $skripsi->catatan }}</p>
                @endif
            </div>

            <dl class="mt-5 grid gap-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <dt class="text-xs uppercase tracking-wide text-slate-500">Pembimbing 1</dt>
                    <dd class="mt-1 font-medium text-slate-800">{{ $skripsi->pembimbing1?->nama ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs uppercase tracking-wide text-slate-500">Pembimbing 2</dt>
                    <dd class="mt-1 font-medium text-slate-800">{{ $skripsi->pembimbing2?->nama ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs uppercase tracking-wide text-slate-500">Penguji</dt>
                    <dd class="mt-1 font-medium text-slate-800">
                        {{ collect([$skripsi->penguji1?->nama, $skripsi->penguji2?->nama, $skripsi->penguji3?->nama])->filter()->implode(', ') ?: '-' }}
                    </dd>
                </div>
                <div>
                    <dt class="text-xs uppercase tracking-wide text-slate-500">Nilai Sidang</dt>
                    <dd class="mt-1 font-medium text-slate-800">
                        {{ $skripsi->nilai_akhir !== null ? number_format((float) $skripsi->nilai_akhir, 2, ',', '.') : '-' }}
                        {{ $skripsi->nilai_huruf ? '('.$skripsi->nilai_huruf.')' : '' }}
                    </dd>
                </div>
            </dl>

            @if ($skripsi->tanggal_sidang)
                <div class="mt-4 rounded-xl border border-sky-200 bg-sky-50 p-4 text-sm text-sky-900">
                    <p class="text-xs font-semibold uppercase tracking-wide">Jadwal Sidang</p>
                    <p class="mt-1 font-semibold">{{ $skripsi->tanggalSidangTeks() }}</p>
                    <p>{{ $skripsi->ruang_sidang }}</p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <a href="{{ route('skripsi.berita-acara.cetak', $skripsi) }}" target="_blank" rel="noopener"
                           class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700">Cetak Berita Acara</a>
                        <a href="{{ route('skripsi.berita-acara.pdf', $skripsi) }}"
                           class="rounded-lg border border-indigo-200 bg-white px-3 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-50">Unduh PDF</a>
                    </div>
                </div>
            @endif

            @if ($skripsi->file_revisi_final)
                <p class="mt-4 text-sm">
                    <a href="{{ asset('uploads/'.$skripsi->file_revisi_final) }}" target="_blank" class="font-medium text-indigo-700 hover:underline">Lihat revisi final</a>
                    <span class="text-xs text-slate-500">({{ $skripsi->revisi_final_at?->locale('id')->translatedFormat('d F Y H:i') }})</span>
                </p>

                @if ($bisaCekKemiripan)
                    @php
                        $ambang = \App\Models\PengaturanSistem::ambangKemiripanTugas();
                        $persen = $cekSkripsi?->persentase;
                        $warna = 'text-emerald-700';
                        if ($cekSkripsi && $cekSkripsi->status_ekstraksi === 'berhasil' && $persen !== null) {
                            if ($persen >= $ambang) {
                                $warna = 'text-rose-700';
                            } elseif ($persen >= $ambang * 0.8) {
                                $warna = 'text-amber-700';
                            }
                        } elseif ($cekSkripsi && $cekSkripsi->status_ekstraksi !== 'berhasil') {
                            $warna = 'text-rose-700';
                        }
                    @endphp
                    <div class="mt-4 rounded-xl border border-slate-200 bg-white p-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="text-sm font-semibold text-slate-900">Kemiripan Revisi Final</p>
                            <form method="POST" action="{{ route('skripsi.cek-kemiripan', $skripsi) }}">
                                @csrf
                                <button type="submit" class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700">
                                    {{ $cekSkripsi ? 'Cek Ulang' : 'Cek Kemiripan' }}
                                </button>
                            </form>
                        </div>
                        @if ($cekSkripsi === null)
                            <p class="mt-2 text-sm text-slate-500">Belum dicek.</p>
                        @elseif ($cekSkripsi->status_ekstraksi !== 'berhasil')
                            <p class="mt-2 text-sm text-rose-700">{{ $cekSkripsi->pesan_galat }}</p>
                        @else
                            <p class="mt-2 text-2xl font-bold {{ $warna }}">{{ number_format((float) $persen, 0) }}%</p>
                            @if (! empty($cekSkripsi->sumber))
                                <ul class="mt-3 space-y-2 text-sm">
                                    @foreach ($cekSkripsi->sumber as $sumber)
                                        <li class="rounded-lg border border-slate-100 bg-slate-50 p-2">
                                            <p class="font-medium text-slate-800">{{ $sumber['label'] }} ({{ number_format((float) $sumber['persentase'], 0) }}%)</p>
                                            @foreach ($sumber['kutipan'] ?? [] as $kutipan)
                                                <p class="mt-1 text-xs text-slate-600">&ldquo;{{ $kutipan }}&rdquo;</p>
                                            @endforeach
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        @endif
                    </div>
                @endif
            @endif
        </div>

        @include('master.partials.kesalahan-validasi')

        @if ($bisaKelola)
            <div class="grid gap-4 lg:grid-cols-2">
                @if ($skripsi->status === 'diajukan')
                    <form method="POST" action="{{ route('skripsi.setujui-judul', $skripsi) }}" class="rounded-2xl border border-emerald-200 bg-white p-5 shadow-sm">
                        @csrf
                        <h3 class="text-sm font-semibold text-slate-900">Setujui Judul & Tetapkan Tim</h3>
                        <div class="mt-3 grid gap-3 sm:grid-cols-2">
                            @foreach ([
                                'dosen_pembimbing1_id' => 'Pembimbing 1 (wajib)',
                                'dosen_pembimbing2_id' => 'Pembimbing 2',
                                'dosen_penguji1_id' => 'Penguji 1',
                                'dosen_penguji2_id' => 'Penguji 2',
                                'dosen_penguji3_id' => 'Penguji 3',
                            ] as $nama => $label)
                                <div>
                                    <label for="{{ $nama }}" class="mb-1 block text-xs font-medium text-slate-600">{{ $label }}</label>
                                    <select id="{{ $nama }}" name="{{ $nama }}" class="w-full rounded-lg border border-slate-300 bg-white px-2 py-2 text-sm"
                                            @if ($nama === 'dosen_pembimbing1_id') required @endif>
                                        <option value="">-</option>
                                        @foreach ($daftarDosen as $dosen)
                                            <option value="{{ $dosen->id }}" @selected((int) old($nama) === $dosen->id)>{{ $dosen->nama }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endforeach
                        </div>
                        <label for="catatan_setujui" class="mt-3 mb-1 block text-xs font-medium text-slate-600">Catatan (opsional)</label>
                        <textarea id="catatan_setujui" name="catatan" rows="2" maxlength="2000" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('catatan') }}</textarea>
                        <button type="submit" class="mt-3 rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">Setujui Judul</button>
                    </form>

                    <form method="POST" action="{{ route('skripsi.tolak-judul', $skripsi) }}" class="rounded-2xl border border-rose-200 bg-white p-5 shadow-sm">
                        @csrf
                        <h3 class="text-sm font-semibold text-slate-900">Tolak Pengajuan</h3>
                        <label for="catatan_tolak" class="mt-2 mb-1 block text-xs font-medium text-slate-600">Alasan penolakan (wajib)</label>
                        <textarea id="catatan_tolak" name="catatan" rows="3" required minlength="3" maxlength="2000" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                        <button type="submit" class="mt-3 rounded-lg border border-rose-300 px-4 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-50">Tolak</button>
                    </form>
                @endif

                @if (in_array($skripsi->status, ['bimbingan', 'siap_sidang'], true))
                    <form method="POST" action="{{ route('skripsi.jadwal-sidang', $skripsi) }}" class="rounded-2xl border border-sky-200 bg-white p-5 shadow-sm">
                        @csrf
                        <h3 class="text-sm font-semibold text-slate-900">Jadwalkan Sidang</h3>
                        <div class="mt-3 grid gap-3 sm:grid-cols-3">
                            <div>
                                <label for="tanggal_sidang" class="mb-1 block text-xs font-medium text-slate-600">Tanggal</label>
                                <input id="tanggal_sidang" name="tanggal_sidang" type="date" required value="{{ old('tanggal_sidang') }}" class="w-full rounded-lg border border-slate-300 px-2 py-2 text-sm">
                            </div>
                            <div>
                                <label for="jam_sidang" class="mb-1 block text-xs font-medium text-slate-600">Jam</label>
                                <input id="jam_sidang" name="jam_sidang" type="time" required value="{{ old('jam_sidang') }}" class="w-full rounded-lg border border-slate-300 px-2 py-2 text-sm">
                            </div>
                            <div>
                                <label for="ruang_sidang" class="mb-1 block text-xs font-medium text-slate-600">Ruang</label>
                                <input id="ruang_sidang" name="ruang_sidang" type="text" required maxlength="150" value="{{ old('ruang_sidang') }}" class="w-full rounded-lg border border-slate-300 px-2 py-2 text-sm">
                            </div>
                        </div>
                        <button type="submit" class="mt-3 rounded-lg bg-sky-600 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-700">Tetapkan Jadwal</button>
                    </form>
                @endif
            </div>
        @endif

        @if ($bisaNilai && in_array($skripsi->status, ['sidang', 'revisi', 'selesai'], true))
            <form method="POST" action="{{ route('skripsi.nilai', $skripsi) }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                @csrf
                <h3 class="text-sm font-semibold text-slate-900">Input Nilai Sidang</h3>
                <div class="mt-3 grid gap-3 sm:grid-cols-3">
                    <div>
                        <label for="nilai_akhir" class="mb-1 block text-xs font-medium text-slate-600">Nilai Akhir (0-100)</label>
                        <input id="nilai_akhir" name="nilai_akhir" type="number" step="0.01" min="0" max="100" required
                               value="{{ old('nilai_akhir', $skripsi->nilai_akhir) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="catatan_nilai" class="mb-1 block text-xs font-medium text-slate-600">Catatan</label>
                        <input id="catatan_nilai" name="catatan" type="text" maxlength="2000" value="{{ old('catatan') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
                <button type="submit" class="mt-3 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Simpan Nilai</button>
            </form>
        @endif

        @if ($bisaIsiBimbingan && in_array($skripsi->status, ['disetujui_judul', 'bimbingan', 'siap_sidang'], true))
            <form method="POST" action="{{ route('skripsi.bimbingan.store', $skripsi) }}" enctype="multipart/form-data" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                @csrf
                <h3 class="text-sm font-semibold text-slate-900">Isi Bimbingan</h3>
                <div class="mt-3 grid gap-3 sm:grid-cols-2">
                    <div>
                        <label for="tanggal" class="mb-1 block text-xs font-medium text-slate-600">Tanggal</label>
                        <input id="tanggal" name="tanggal" type="date" required value="{{ old('tanggal', now()->toDateString()) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="dosen_id" class="mb-1 block text-xs font-medium text-slate-600">Dosen Pembimbing</label>
                        <select id="dosen_id" name="dosen_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            @foreach (collect([$skripsi->pembimbing1, $skripsi->pembimbing2])->filter() as $dosen)
                                <option value="{{ $dosen->id }}" @selected((int) old('dosen_id') === $dosen->id)>{{ $dosen->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="bab_topik" class="mb-1 block text-xs font-medium text-slate-600">Bab / Topik</label>
                        <input id="bab_topik" name="bab_topik" type="text" required maxlength="255" value="{{ old('bab_topik') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="catatan_mahasiswa" class="mb-1 block text-xs font-medium text-slate-600">Catatan Mahasiswa</label>
                        <textarea id="catatan_mahasiswa" name="catatan_mahasiswa" rows="2" maxlength="2000" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('catatan_mahasiswa') }}</textarea>
                    </div>
                    <div>
                        <label for="file_konsultasi" class="mb-1 block text-xs font-medium text-slate-600">File Konsultasi (PDF/DOC/DOCX, maks 4 MB)</label>
                        <input id="file_konsultasi" name="file_konsultasi" type="file" accept=".pdf,.doc,.docx" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
                <button type="submit" class="mt-3 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Kirim Bimbingan</button>
            </form>
        @endif

        @if ($bisaRevisiFinal && $skripsi->status === 'revisi')
            <form method="POST" action="{{ route('skripsi.revisi-final', $skripsi) }}" enctype="multipart/form-data" class="rounded-2xl border border-amber-200 bg-white p-5 shadow-sm">
                @csrf
                <h3 class="text-sm font-semibold text-slate-900">Unggah Revisi Final</h3>
                <p class="mt-1 text-xs text-slate-500">Unggah naskah revisi final berformat PDF (maksimal 8 MB). Status skripsi menjadi selesai.</p>
                <input name="file_revisi_final" type="file" accept=".pdf" required class="mt-3 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <button type="submit" class="mt-3 rounded-lg bg-amber-600 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-700">Kirim Revisi Final</button>
            </form>
        @endif

        <div class="grid gap-4 lg:grid-cols-2">
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                    <h3 class="text-sm font-semibold text-slate-900">Riwayat Bimbingan</h3>
                    <a href="{{ route('skripsi.bimbingan.index') }}" class="text-xs font-medium text-indigo-700 hover:underline">Semua bimbingan</a>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse ($skripsi->bimbingan as $item)
                        <div class="px-5 py-4 text-sm">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="font-medium text-slate-800">{{ $item->tanggal?->format('d/m/Y') }} &middot; {{ $item->bab_topik }}</p>
                                <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $item->status === 'disetujui' ? 'bg-emerald-100 text-emerald-800' : ($item->status === 'revisi' ? 'bg-rose-100 text-rose-800' : 'bg-slate-100 text-slate-700') }}">{{ $item->label_status }}</span>
                            </div>
                            <p class="mt-1 text-xs text-slate-500">Dosen: {{ $item->dosen?->nama ?? '-' }}</p>
                            @if ($item->catatan_mahasiswa)
                                <p class="mt-1 text-slate-600">{{ $item->catatan_mahasiswa }}</p>
                            @endif
                            @if ($item->file_konsultasi)
                                <p class="mt-1"><a href="{{ asset('uploads/'.$item->file_konsultasi) }}" target="_blank" class="text-xs font-medium text-indigo-700 hover:underline">Lihat file konsultasi</a></p>
                            @endif
                            @if ($item->catatan_dosen)
                                <p class="mt-1 rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-700"><strong>Catatan dosen:</strong> {{ $item->catatan_dosen }}</p>
                            @endif
                            @if ($bisaTinjau && $item->status === 'menunggu')
                                <form method="POST" action="{{ route('skripsi.bimbingan.tinjau', $item) }}" class="mt-3 space-y-2">
                                    @csrf
                                    <select name="status" class="w-full rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-sm">
                                        <option value="disetujui">Disetujui</option>
                                        <option value="revisi">Revisi</option>
                                    </select>
                                    <textarea name="catatan_dosen" rows="2" maxlength="2000" placeholder="Catatan dosen" class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-sm"></textarea>
                                    <button type="submit" class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700">Simpan Tinjauan</button>
                                </form>
                            @endif
                        </div>
                    @empty
                        <p class="px-5 py-8 text-center text-sm text-slate-500">Belum ada catatan bimbingan.</p>
                    @endforelse
                </div>
            </div>

            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h3 class="text-sm font-semibold text-slate-900">Checklist Persyaratan</h3>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse ($skripsi->persyaratan as $syarat)
                        <div class="flex flex-wrap items-center justify-between gap-2 px-5 py-3 text-sm">
                            <div>
                                <p class="font-medium text-slate-800">{{ $syarat->nama }}</p>
                                @if ($syarat->file)
                                    <a href="{{ asset('uploads/'.$syarat->file) }}" target="_blank" class="text-xs text-indigo-700 hover:underline">Lihat file syarat</a>
                                @endif
                            </div>
                            @if ($bisaKelola)
                                <form method="POST" action="{{ route('skripsi.persyaratan.centang', $syarat) }}" class="flex items-center gap-2">
                                    @csrf
                                    <input type="hidden" name="terpenuhi" value="{{ $syarat->terpenuhi ? 0 : 1 }}">
                                    <button type="submit" class="rounded-lg px-3 py-1.5 text-xs font-semibold {{ $syarat->terpenuhi ? 'bg-emerald-100 text-emerald-800 hover:bg-emerald-200' : 'border border-slate-300 text-slate-700 hover:bg-slate-100' }}">
                                        {{ $syarat->terpenuhi ? 'Terpenuhi' : 'Tandai terpenuhi' }}
                                    </button>
                                </form>
                            @else
                                <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $syarat->terpenuhi ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $syarat->terpenuhi ? 'Terpenuhi' : 'Belum' }}
                                </span>
                            @endif
                        </div>
                    @empty
                        <p class="px-5 py-8 text-center text-sm text-slate-500">Belum ada checklist persyaratan.</p>
                    @endforelse
                </div>
                @if ($bisaKelola)
                    <form method="POST" action="{{ route('skripsi.persyaratan.store', $skripsi) }}" enctype="multipart/form-data" class="space-y-2 border-t border-slate-200 p-5">
                        @csrf
                        <label for="nama_syarat" class="block text-xs font-medium text-slate-600">Tambah syarat</label>
                        <input id="nama_syarat" name="nama" type="text" required maxlength="200" placeholder="Nama syarat" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <input name="file" type="file" accept=".pdf,.jpg,.jpeg,.png" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <button type="submit" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100">Tambah Syarat</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
@endsection
