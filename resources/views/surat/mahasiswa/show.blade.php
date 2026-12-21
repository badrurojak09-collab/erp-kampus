@extends('layouts.app')

@section('judul', 'Detail Pengajuan Surat')

@section('konten')
    <div class="max-w-2xl space-y-4">
        <a href="{{ route('surat-saya.index') }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali</a>

        @include('partials.dokumen-pratinjau')

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg font-semibold text-slate-900">{{ $surat->label_jenis_surat }}</h2>
                    <p class="font-mono text-sm text-slate-500">{{ $surat->nomor_surat ?? '(belum bernomor)' }}</p>
                </div>
                <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $surat->pengajuan_status === 'disetujui' ? 'bg-emerald-100 text-emerald-800' : ($surat->pengajuan_status === 'menunggu' ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-800') }}">
                    {{ $surat->label_pengajuan_status }}
                </span>
            </div>

            <dl class="mt-4 space-y-2 text-sm">
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Perihal</dt><dd class="text-right font-medium text-slate-800">{{ $surat->perihal }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Tujuan</dt><dd class="text-right font-medium text-slate-800">{{ $surat->tujuan ?? '-' }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Tanggal Pengajuan</dt><dd class="font-medium text-slate-800">{{ $surat->created_at?->format('d/m/Y H:i') }}</dd></div>
                @if ($surat->diverifikasiOleh)
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Diverifikasi Oleh</dt><dd class="font-medium text-slate-800">{{ $surat->diverifikasiOleh->name }} &middot; {{ $surat->diverifikasi_at?->format('d/m/Y H:i') }}</dd></div>
                @endif
                @if ($surat->catatan_verifikasi)
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Catatan</dt><dd class="text-right font-medium text-slate-800">{{ $surat->catatan_verifikasi }}</dd></div>
                @endif
            </dl>

            @if ($surat->pengajuan_status === 'disetujui')
                <div class="mt-5 flex flex-wrap gap-2 border-t border-slate-200 pt-4">
                    <a href="{{ route('surat-saya.cetak', $surat) }}" target="_blank" rel="noopener" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Lihat / Cetak Surat</a>
                    <a href="{{ route('surat-saya.pdf', $surat) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Unduh PDF</a>
                </div>
                @if ($surat->token_verifikasi)
                    <p class="mt-3 break-all text-xs text-slate-500">Verifikasi publik: <a href="{{ route('surat.verifikasi', $surat->token_verifikasi) }}" target="_blank" class="text-indigo-700 hover:underline">{{ route('surat.verifikasi', $surat->token_verifikasi) }}</a></p>
                @endif
            @elseif ($surat->pengajuan_status === 'menunggu')
                <form method="POST" action="{{ route('surat-saya.batal', $surat) }}" class="mt-5 border-t border-slate-200 pt-4" onsubmit="return confirm('Batalkan pengajuan surat ini?');">
                    @csrf
                    <button type="submit" class="rounded-lg border border-rose-200 px-4 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-50">Batalkan Pengajuan</button>
                </form>
            @endif

            @if ($surat->dokumen_pendukung)
                <div class="mt-4 border-t border-slate-200 pt-4 text-sm">
                    <p class="mb-1 font-medium text-slate-700">Dokumen Pendukung</p>
                    <p class="mb-2 text-xs text-slate-500">Penyimpanan: {{ $surat->dokumen_pendukung_penyimpanan === 'drive' ? 'Google Drive' : 'Lokal' }}</p>
                    @if ($surat->dokumen_pendukung_drive_url)
                        <a href="{{ $surat->dokumen_pendukung_drive_url }}" target="_blank" class="text-indigo-700 hover:underline">Buka di Google Drive</a>
                    @endif
                    <a href="{{ asset('uploads/'.$surat->dokumen_pendukung) }}" target="_blank" class="text-indigo-700 hover:underline">Buka berkas lokal</a>
                </div>
            @endif
        </div>
    </div>
@endsection
