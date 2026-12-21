@extends('layouts.app')

@section('judul', 'Pengaturan QRIS')

@section('konten')
    <div class="max-w-3xl space-y-4">
        @if (session('sukses'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('sukses') }}</div>
        @endif

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-base font-semibold text-slate-900">Pembayaran QRIS Statis</h2>
            <p class="mt-1 text-sm text-slate-500">
                Kampus memakai QRIS statis milik sendiri. Mahasiswa membayar nominal unik lalu mengunggah bukti untuk diverifikasi admin keuangan.
            </p>

            <form method="POST" action="{{ route('keuangan.qris.update') }}" enctype="multipart/form-data" class="mt-5 space-y-5">
                @csrf
                @method('PUT')

                @include('master.partials.kesalahan-validasi')
                @include('keuangan.qris._form', ['qris' => $qris])

                <div class="flex justify-end">
                    <button type="submit" class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Simpan Pengaturan QRIS</button>
                </div>
            </form>
        </div>
    </div>
@endsection
