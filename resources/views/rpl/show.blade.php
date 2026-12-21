@extends('layouts.app')

@section('judul', 'Detail Pengajuan RPL')

@section('konten')
    <div class="space-y-5">
        @include('partials.dokumen-pratinjau')

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-indigo-600">Pengajuan RPL</p>
                    <h2 class="mt-1 text-lg font-semibold text-slate-900">{{ $pengajuan->mahasiswa?->nama }}</h2>
                    <p class="text-sm text-slate-500">
                        {{ $pengajuan->mahasiswa?->nim }} &middot; {{ $pengajuan->mahasiswa?->prodi?->nama }}
                        &middot; Diajukan {{ $pengajuan->tanggal_pengajuan?->format('d/m/Y') ?? '-' }}
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span @class([
                        'rounded-full px-2.5 py-1 text-xs font-semibold',
                        'bg-emerald-100 text-emerald-800' => $pengajuan->status === 'disetujui',
                        'bg-sky-100 text-sky-800' => in_array($pengajuan->status, ['verifikasi', 'dinilai'], true),
                        'bg-slate-100 text-slate-700' => $pengajuan->status === 'diajukan',
                        'bg-rose-100 text-rose-800' => $pengajuan->status === 'ditolak',
                    ])>{{ $pengajuan->label_status }}</span>
                    <a href="{{ route('rpl.index') }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali</a>
                </div>
            </div>
            @if ($pengajuan->catatan)
                <p class="mt-4 rounded-lg bg-slate-50 px-4 py-3 text-sm text-slate-700"><strong>Catatan:</strong> {{ $pengajuan->catatan }}</p>
            @endif
            <div class="mt-4 flex flex-wrap gap-2">
                <a href="{{ route('rpl.berita-acara.cetak', $pengajuan) }}" target="_blank" class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700">Cetak Berita Acara</a>
                <a href="{{ route('rpl.berita-acara.pdf', $pengajuan) }}" class="rounded-lg border border-indigo-200 bg-white px-3 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-50">Unduh PDF</a>
            </div>
        </div>

        @include('master.partials.kesalahan-validasi')

        @if ($bisaKelola)
            <div class="grid gap-4 lg:grid-cols-2">
                @if (in_array($pengajuan->status, ['diajukan', 'verifikasi'], true))
                    <form method="POST" action="{{ route('rpl.asesor', $pengajuan) }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        @csrf
                        <h3 class="text-sm font-semibold text-slate-900">Tetapkan Asesor</h3>
                        <label for="asesor_id" class="mt-2 mb-1 block text-xs font-medium text-slate-600">Asesor untuk seluruh mata kuliah</label>
                        <select id="asesor_id" name="asesor_id" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            <option value="">- Pilih dosen -</option>
                            @foreach ($daftarDosen as $dosen)
                                <option value="{{ $dosen->id }}" @selected((int) old('asesor_id', $pengajuan->mataKuliah->first()?->asesor_id) === $dosen->id)>{{ $dosen->nama }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="mt-3 rounded-lg bg-sky-600 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-700">Tetapkan Asesor</button>
                    </form>
                @endif

                @if (in_array($pengajuan->status, ['verifikasi', 'dinilai'], true))
                    <form method="POST" action="{{ route('rpl.setujui', $pengajuan) }}" class="rounded-2xl border border-emerald-200 bg-white p-5 shadow-sm">
                        @csrf
                        <h3 class="text-sm font-semibold text-slate-900">Setujui Pengajuan</h3>
                        <p class="mt-1 text-xs text-slate-500">Nilai mata kuliah dengan rekomendasi lulus akan masuk ke transkrip mahasiswa.</p>
                        <button type="submit" class="mt-3 rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">Setujui RPL</button>
                    </form>
                @endif
            </div>

            @if (! in_array($pengajuan->status, ['disetujui', 'ditolak'], true))
                <form method="POST" action="{{ route('rpl.tolak', $pengajuan) }}" class="rounded-2xl border border-rose-200 bg-white p-5 shadow-sm">
                    @csrf
                    <h3 class="text-sm font-semibold text-slate-900">Tolak Pengajuan</h3>
                    <label for="catatan_tolak" class="mt-2 mb-1 block text-xs font-medium text-slate-600">Alasan (wajib)</label>
                    <textarea id="catatan_tolak" name="catatan" rows="2" required minlength="3" maxlength="2000" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                    <button type="submit" class="mt-3 rounded-lg border border-rose-300 px-4 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-50">Tolak</button>
                </form>
            @endif
        @endif

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-5 py-4">
                <h3 class="text-sm font-semibold text-slate-900">Mata Kuliah yang Diajukan</h3>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse ($pengajuan->mataKuliah as $item)
                    <div class="px-5 py-4 text-sm">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <p class="font-medium text-slate-800">{{ $item->mataKuliah?->kode }} - {{ $item->mataKuliah?->nama }}</p>
                                <p class="text-xs text-slate-500">{{ $item->sks }} SKS &middot; Asesor: {{ $item->asesor?->nama ?? '-' }}</p>
                            </div>
                            <span @class([
                                'rounded-full px-2.5 py-1 text-xs font-semibold',
                                'bg-emerald-100 text-emerald-800' => $item->rekomendasi === 'lulus',
                                'bg-rose-100 text-rose-800' => $item->rekomendasi === 'tidak_lulus',
                                'bg-slate-100 text-slate-600' => $item->rekomendasi === null,
                            ])>{{ $item->label_rekomendasi }}</span>
                        </div>
                        @if ($item->dasar_usulan)
                            <p class="mt-1 text-slate-600"><strong>Dasar usulan:</strong> {{ $item->dasar_usulan }}</p>
                        @endif
                        @if ($item->file_bukti)
                            <p class="mt-1"><a href="{{ asset('uploads/'.$item->file_bukti) }}" target="_blank" class="text-xs font-medium text-indigo-700 hover:underline">Lihat file bukti</a></p>
                        @endif
                        @if ($item->nilai_angka !== null || $item->rekomendasi !== null)
                            <p class="mt-1 text-slate-700">Nilai: {{ $item->nilai_angka !== null ? number_format($item->nilai_angka, 2, ',', '.') : '-' }} ({{ $item->nilai_huruf ?? '-' }})</p>
                        @endif
                        @if ($item->catatan)
                            <p class="mt-1 rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-700"><strong>Catatan asesor:</strong> {{ $item->catatan }}</p>
                        @endif
                        @if ($bisaNilai && $item->asesor_id !== null && in_array($pengajuan->status, ['verifikasi', 'dinilai'], true))
                            <form method="POST" action="{{ route('rpl.nilai', $item) }}" class="mt-3 grid gap-2 sm:grid-cols-4">
                                @csrf
                                <div>
                                    <label for="nilai_{{ $item->id }}" class="sr-only">Nilai angka</label>
                                    <input id="nilai_{{ $item->id }}" name="nilai_angka" type="number" step="0.01" min="0" max="100" required placeholder="Nilai 0-100" value="{{ old('nilai_angka', $item->nilai_angka) }}" class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-xs">
                                </div>
                                <div>
                                    <label for="rekomendasi_{{ $item->id }}" class="sr-only">Rekomendasi</label>
                                    <select id="rekomendasi_{{ $item->id }}" name="rekomendasi" required class="w-full rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-xs">
                                        <option value="">- Rekomendasi -</option>
                                        @foreach (\App\Models\RplMataKuliah::REKOMENDASI as $nilai => $label)
                                            <option value="{{ $nilai }}" @selected($item->rekomendasi === $nilai)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label for="catatan_{{ $item->id }}" class="sr-only">Catatan</label>
                                    <input id="catatan_{{ $item->id }}" name="catatan" type="text" maxlength="2000" placeholder="Catatan" value="{{ old('catatan', $item->catatan) }}" class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-xs">
                                </div>
                                <div>
                                    <button type="submit" class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700">Simpan Penilaian</button>
                                </div>
                            </form>
                        @endif
                    </div>
                @empty
                    <p class="px-5 py-8 text-center text-sm text-slate-500">Tidak ada mata kuliah.</p>
                @endforelse
            </div>
        </div>
    </div>
@endsection
