@extends('layouts.app')

@section('judul', 'Detail Surat')

@section('konten')
    <div class="max-w-3xl space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('surat.index') }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali</a>
            <div class="flex flex-wrap gap-2">
                @if ($surat->sudahTerbit())
                    <a href="{{ route('surat.cetak', $surat) }}" target="_blank" rel="noopener" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Cetak</a>
                    <a href="{{ route('surat.pdf', $surat) }}" class="rounded-lg border border-indigo-200 bg-indigo-50 px-4 py-2 text-sm font-medium text-indigo-700 hover:bg-indigo-100">Unduh PDF</a>
                @endif
                <a href="{{ route('surat.edit', $surat) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Ubah</a>
                <form method="POST" action="{{ route('surat.destroy', $surat) }}" onsubmit="return confirm('Hapus surat ini?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rounded-lg border border-rose-200 px-4 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-50">Hapus</button>
                </form>
            </div>
        </div>

        @include('partials.dokumen-pratinjau')

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-lg font-semibold text-slate-900">{{ $surat->perihal }}</h2>
            <p class="font-mono text-sm text-slate-500">{{ $surat->nomor_surat ?? '(belum bernomor)' }}</p>

            <dl class="mt-4 space-y-2 text-sm">
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Jenis</dt><dd class="font-medium text-slate-800">{{ $surat->label_jenis }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Sumber</dt><dd class="font-medium text-slate-800">{{ $surat->sumber === 'mahasiswa' ? 'Pengajuan Mahasiswa' : 'Admin' }}</dd></div>
                @if ($surat->sumber === 'mahasiswa')
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Pemohon</dt><dd class="font-medium text-slate-800">{{ $surat->mahasiswa?->nama ?? '-' }} ({{ $surat->mahasiswa?->nim ?? '-' }})</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Jenis Surat</dt><dd class="font-medium text-slate-800">{{ $surat->label_jenis_surat }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Status Pengajuan</dt><dd class="font-medium text-slate-800">{{ $surat->label_pengajuan_status }}</dd></div>
                @endif
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Tanggal</dt><dd class="font-medium text-slate-800">{{ $surat->tanggal?->format('d/m/Y') }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Pengirim</dt><dd class="font-medium text-slate-800">{{ $surat->pengirim ?? '-' }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Tujuan</dt><dd class="font-medium text-slate-800">{{ $surat->tujuan ?? '-' }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Sifat</dt><dd class="font-medium text-slate-800">{{ $surat->label_sifat }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Lampiran</dt><dd class="font-medium text-slate-800">{{ $surat->lampiran ?? '-' }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Status</dt><dd class="font-medium text-slate-800">{{ $surat->label_status }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Versi</dt><dd class="font-medium text-slate-800">{{ $surat->versi }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Dicatat Oleh</dt><dd class="font-medium text-slate-800">{{ $surat->user?->name ?? '-' }}</dd></div>
                @if ($surat->diverifikasiOleh)
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Diverifikasi Oleh</dt><dd class="font-medium text-slate-800">{{ $surat->diverifikasiOleh->name }} &middot; {{ $surat->diverifikasi_at?->format('d/m/Y H:i') }}</dd></div>
                @endif
                @if ($surat->catatan_verifikasi)
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Catatan Verifikasi</dt><dd class="text-right font-medium text-slate-800">{{ $surat->catatan_verifikasi }}</dd></div>
                @endif
                @if ($surat->token_verifikasi)
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500">Verifikasi Publik</dt>
                        <dd class="text-right"><a href="{{ route('surat.verifikasi', $surat->token_verifikasi) }}" target="_blank" class="break-all text-xs text-indigo-700 hover:underline">{{ route('surat.verifikasi', $surat->token_verifikasi) }}</a></dd>
                    </div>
                @endif
            </dl>

            @if ($surat->sumber === 'mahasiswa' && $surat->pengajuan_status === 'menunggu')
                <div class="mt-5 grid gap-3 border-t border-slate-200 pt-4 sm:grid-cols-2">
                    <form method="POST" action="{{ route('surat.pengajuan.setujui', $surat) }}" class="space-y-2">
                        @csrf
                        <label for="catatan_setujui" class="block text-xs font-medium text-slate-600">Catatan persetujuan (opsional)</label>
                        <textarea id="catatan_setujui" name="catatan" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                        <button type="submit" class="w-full rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">Setujui &amp; Terbitkan</button>
                    </form>
                    <form method="POST" action="{{ route('surat.pengajuan.tolak', $surat) }}" class="space-y-2">
                        @csrf
                        <label for="catatan_tolak" class="block text-xs font-medium text-slate-600">Catatan penolakan (wajib)</label>
                        <textarea id="catatan_tolak" name="catatan" rows="2" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                        <button type="submit" class="w-full rounded-lg border border-rose-200 bg-rose-50 px-4 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-100">Tolak Pengajuan</button>
                    </form>
                </div>
            @endif

            @if ($surat->file_scan)
                <div class="mt-4 border-t border-slate-200 pt-4">
                    <p class="mb-1 text-sm font-medium text-slate-700">Berkas Scan</p>
                    <p class="mb-2 text-xs text-slate-500">Penyimpanan: {{ $surat->file_scan_penyimpanan === 'drive' ? 'Google Drive' : 'Lokal' }}</p>
                    @if ($surat->file_scan_drive_url)
                        <a href="{{ $surat->file_scan_drive_url }}" target="_blank" class="text-sm text-indigo-700 hover:underline">Buka berkas scan di Google Drive</a>
                    @endif
                    <a href="{{ asset('uploads/'.$surat->file_scan) }}" target="_blank" class="text-sm text-indigo-700 hover:underline">Buka berkas scan lokal</a>
                </div>
            @endif

            @if ($surat->dokumen_pendukung)
                <div class="mt-4 border-t border-slate-200 pt-4">
                    <p class="mb-1 text-sm font-medium text-slate-700">Dokumen Pendukung</p>
                    <p class="mb-2 text-xs text-slate-500">Penyimpanan: {{ $surat->dokumen_pendukung_penyimpanan === 'drive' ? 'Google Drive' : 'Lokal' }}</p>
                    @if ($surat->dokumen_pendukung_drive_url)
                        <a href="{{ $surat->dokumen_pendukung_drive_url }}" target="_blank" class="text-sm text-indigo-700 hover:underline">Buka dokumen pendukung di Google Drive</a>
                    @endif
                    <a href="{{ asset('uploads/'.$surat->dokumen_pendukung) }}" target="_blank" class="text-sm text-indigo-700 hover:underline">Buka dokumen pendukung lokal</a>
                </div>
            @endif
        </div>

        @if ($surat->revisi->isNotEmpty())
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h3 class="text-sm font-semibold text-slate-900">Riwayat Revisi</h3>
                <div class="mt-3 space-y-3">
                    @foreach ($surat->revisi as $revisi)
                        <div class="rounded-lg border border-slate-200 p-3 text-xs">
                            <p class="font-semibold text-slate-800">Versi {{ $revisi->versi }} &middot; {{ $revisi->user?->name ?? '-' }} &middot; {{ $revisi->created_at?->format('d/m/Y H:i') }}</p>
                            @if ($revisi->catatan)
                                <p class="mt-1 text-slate-600">{{ $revisi->catatan }}</p>
                            @endif
                            <ul class="mt-2 space-y-1 text-slate-600">
                                @foreach (($revisi->perubahan ?? []) as $kolom => $ubah)
                                    <li><span class="font-medium">{{ $kolom }}</span>: {{ is_scalar($ubah['sebelum'] ?? null) ? ($ubah['sebelum'] ?? '-') : '-' }} &rarr; {{ is_scalar($ubah['sesudah'] ?? null) ? ($ubah['sesudah'] ?? '-') : '-' }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        @if ($surat->auditLog->isNotEmpty())
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h3 class="text-sm font-semibold text-slate-900">Audit Log Surat</h3>
                <ul class="mt-3 divide-y divide-slate-100 text-xs">
                    @foreach ($surat->auditLog as $log)
                        <li class="py-2">
                            <span class="font-semibold uppercase text-slate-700">{{ $log->aksi }}</span>
                            &middot; {{ $log->user?->name ?? 'sistem' }}
                            &middot; {{ $log->created_at?->format('d/m/Y H:i') }}
                            @if ($log->keterangan)
                                <p class="mt-0.5 text-slate-600">{{ $log->keterangan }}</p>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
@endsection
