@extends('layouts.app')

@section('judul', 'Impor Koleksi Buku')

@section('konten')
    <div class="max-w-2xl space-y-4">
        <a href="{{ route('perpustakaan.buku.index') }}" class="inline-flex items-center gap-1.5 text-sm text-slate-600 hover:text-slate-900">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
            Kembali ke Data Buku
        </a>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-base font-semibold text-slate-900">Impor Buku dari Excel (.xlsx) atau CSV</h2>
            <p class="mt-1 text-sm text-slate-600">
                Gunakan templat resmi agar nama kolom sesuai. Jika ISBN sudah ada di database, data buku akan diperbarui. Buku baru otomatis dibuatkan eksemplar sesuai kolom <code class="rounded bg-slate-100 px-1 text-xs">jumlah_salinan</code>.
            </p>

            <div class="mt-4 flex flex-wrap gap-2">
                <a href="{{ route('perpustakaan.buku.templat.xlsx') }}" class="rounded-lg border border-indigo-200 bg-indigo-50 px-3.5 py-2 text-sm font-medium text-indigo-800 hover:bg-indigo-100">Unduh Templat XLSX</a>
                <a href="{{ route('perpustakaan.buku.templat.csv') }}" class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Unduh Templat CSV</a>
            </div>

            <form method="POST" enctype="multipart/form-data" action="{{ route('perpustakaan.buku.impor.proses') }}" class="mt-5 space-y-4 border-t border-slate-100 pt-4">
                @csrf
                @include('master.partials.kesalahan-validasi')

                <div>
                    <label for="berkas" class="mb-1 block text-sm font-medium text-slate-700">Pilih Berkas XLSX / CSV (maks. 5 MB)</label>
                    <input id="berkas" name="berkas" type="file" accept=".xlsx,.csv,.txt" required class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-600 file:px-3.5 file:py-2 file:text-sm file:font-semibold file:text-white hover:file:bg-indigo-700">
                </div>

                <div class="flex gap-2">
                    <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Proses Impor</button>
                    <a href="{{ route('perpustakaan.buku.index') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-100">Batal</a>
                </div>
            </form>
        </div>

        @if (session('galat_impor'))
            <div class="rounded-2xl border border-rose-200 bg-rose-50 p-5 text-sm text-rose-800">
                <p class="font-semibold">Rincian baris yang gagal diimpor:</p>
                <ul class="mt-2 list-disc space-y-1 pl-5 text-xs">
                    @foreach ((array) session('galat_impor') as $pesan)
                        <li>{{ $pesan }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
@endsection
