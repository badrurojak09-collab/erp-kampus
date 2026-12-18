@extends('layouts.app')

@section('judul', 'Persiapan Reakreditasi Institusi')

@section('konten')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 class="text-base font-semibold text-slate-900">Persiapan Reakreditasi Institusi</h2>
            <p class="text-xs text-slate-500">Kelola borang/LED dan penilaian pemenuhan butir untuk institusi.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('akreditasi.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Kembali</a>
            <a href="{{ route('akreditasi.institusi.edit') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Riwayat &amp; Data</a>
        </div>
    </div>

    @include('pmb.akreditasi._persiapan', ['prodiId' => null, 'persiapan' => $persiapan, 'bisaKelola' => $bisaKelola])
@endsection
