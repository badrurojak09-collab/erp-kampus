@extends('layouts.app')

@section('judul', 'Detail Cuti')

@section('konten')
    <div class="max-w-2xl space-y-4">
        <a href="{{ route('sdm.cuti.index') }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali</a>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg font-semibold text-slate-900">{{ $cuti->pegawai?->nama }}</h2>
                    <p class="text-sm text-slate-500">{{ $cuti->pegawai?->nip }} &middot; {{ $cuti->pegawai?->prodi?->nama }}</p>
                </div>
                <span class="rounded-full px-3 py-1 text-xs font-semibold
                    @class([
                        'bg-amber-100 text-amber-800' => $cuti->status === 'diajukan',
                        'bg-sky-100 text-sky-800' => $cuti->status === 'direkomendasikan',
                        'bg-emerald-100 text-emerald-800' => $cuti->status === 'disetujui',
                        'bg-rose-100 text-rose-800' => $cuti->status === 'ditolak',
                    ])">
                    {{ $cuti->label_status }}
                </span>
            </div>

            <dl class="mt-4 space-y-2 text-sm">
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Jenis Cuti</dt><dd class="font-medium text-slate-800">{{ $cuti->jenisCuti?->nama }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Tanggal</dt><dd class="font-medium text-slate-800">{{ $cuti->tanggal_mulai?->format('d/m/Y') }} - {{ $cuti->tanggal_selesai?->format('d/m/Y') }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Jumlah Hari</dt><dd class="font-medium text-slate-800">{{ $cuti->jumlah_hari }} hari</dd></div>
                <div><dt class="text-slate-500">Alasan</dt><dd class="mt-1 text-slate-800">{{ $cuti->alasan }}</dd></div>
                @if ($cuti->dokumen)
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500">Dokumen Pendukung</dt>
                        <dd><a href="{{ asset('uploads/'.$cuti->dokumen) }}" target="_blank" rel="noopener" class="font-medium text-indigo-600 hover:underline">Lihat dokumen</a></dd>
                    </div>
                @endif
                @if ($saldo)
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Saldo Cuti {{ $saldo->tahun }}</dt><dd class="font-medium text-slate-800">{{ $saldo->sisa }} hari tersisa</dd></div>
                @endif
                @if ($cuti->perekomendasi)
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500">Rekomendasi Atasan/Kaprodi</dt>
                        <dd class="text-right font-medium text-slate-800">
                            {{ $cuti->perekomendasi->name }} &middot; {{ $cuti->direkomendasikan_at?->format('d/m/Y H:i') }}
                        </dd>
                    </div>
                @endif
                @if ($cuti->catatan_rekomendasi)
                    <div><dt class="text-slate-500">Catatan Rekomendasi</dt><dd class="mt-1 text-slate-800">{{ $cuti->catatan_rekomendasi }}</dd></div>
                @endif
                @if ($cuti->penyetuju)
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Diproses Oleh</dt><dd class="font-medium text-slate-800">{{ $cuti->penyetuju->name }} &middot; {{ $cuti->disetujui_at?->format('d/m/Y H:i') }}</dd></div>
                @endif
                @if ($cuti->alasan_penolakan)
                    <div><dt class="text-slate-500">Alasan Penolakan</dt><dd class="mt-1 text-rose-700">{{ $cuti->alasan_penolakan }}</dd></div>
                @endif
            </dl>
        </div>

        @if ($cuti->status === 'diajukan' && auth()->user()->can('rekomendasi', $cuti))
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h3 class="mb-3 text-sm font-semibold text-slate-900">Rekomendasi Atasan Langsung / Kaprodi</h3>
                <form method="POST" action="{{ route('sdm.cuti.rekomendasi', $cuti) }}" class="space-y-3">
                    @csrf
                    <div>
                        <label for="catatan_rekomendasi" class="mb-1 block text-xs font-medium text-slate-600">Catatan Rekomendasi (opsional)</label>
                        <textarea id="catatan_rekomendasi" name="catatan_rekomendasi" rows="2" maxlength="1000" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('catatan_rekomendasi') }}</textarea>
                    </div>
                    <button type="submit" class="rounded-lg bg-sky-600 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-700">Beri Rekomendasi</button>
                </form>
                <p class="mt-2 text-xs text-slate-500">Setelah direkomendasikan, pengajuan diteruskan ke admin SDM untuk keputusan akhir.</p>
            </div>
        @endif

        @if (auth()->user()->isAdminSdm() && ($cuti->status === 'direkomendasikan' || ($cuti->status === 'diajukan' && ! $cuti->pegawai?->atasan_id)))
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h3 class="mb-3 text-sm font-semibold text-slate-900">Keputusan Admin SDM</h3>
                <div class="flex flex-wrap items-start gap-4">
                    <form method="POST" action="{{ route('sdm.cuti.setujui', $cuti) }}">
                        @csrf
                        <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">Setujui</button>
                    </form>
                    <form method="POST" action="{{ route('sdm.cuti.tolak', $cuti) }}" class="flex flex-wrap items-center gap-2">
                        @csrf
                        <input name="alasan_penolakan" type="text" required minlength="5" maxlength="1000" placeholder="Alasan penolakan" class="w-64 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <button type="submit" class="rounded-lg border border-rose-200 px-4 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-50">Tolak</button>
                    </form>
                </div>
                <p class="mt-2 text-xs text-slate-500">Saldo cuti dipotong otomatis saat pengajuan disetujui.</p>
            </div>
        @elseif (auth()->user()->isAdminSdm() && $cuti->status === 'diajukan' && $cuti->pegawai?->atasan_id)
            <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                Pengajuan masih menunggu rekomendasi atasan langsung/kaprodi sebelum dapat diputuskan admin SDM.
            </div>
        @endif
    </div>
@endsection
