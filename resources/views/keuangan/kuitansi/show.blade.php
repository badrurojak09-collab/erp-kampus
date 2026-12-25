@extends('layouts.app')

@section('judul', 'Kuitansi '.$kuitansi->nomor)

@section('konten')
    <div class="max-w-2xl space-y-4">
        <a href="{{ auth()->user()->isMahasiswa() ? route('keuangan.kuitansi-saya.index') : route('keuangan.kuitansi.index') }}"
           class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali</a>

        @include('partials.dokumen-pratinjau')

        @include('keuangan.kuitansi._isi', ['kuitansi' => $kuitansi])

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('keuangan.kuitansi.cetak', $kuitansi) }}"
               class="inline-block rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
                Cetak Kuitansi
            </a>
            <a href="{{ route('keuangan.kuitansi.pdf', $kuitansi) }}"
               class="inline-block rounded-lg border border-indigo-200 bg-indigo-50 px-4 py-2.5 text-sm font-semibold text-indigo-700 hover:bg-indigo-100">
                Unduh PDF
            </a>
            @if ($kuitansi->pembayaran && ($kuitansi->pembayaran->bukti_bayar || $kuitansi->pembayaran->bukti_bayar_drive_id))
                <a href="{{ route('keuangan.pembayaran.bukti', $kuitansi->pembayaran) }}" target="_blank"
                   class="inline-block rounded-lg border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-100">
                    Lihat Bukti Bayar
                </a>
            @endif
        </div>
    </div>
@endsection
