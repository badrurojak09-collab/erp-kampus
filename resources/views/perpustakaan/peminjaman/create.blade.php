@extends('layouts.app')

@section('judul', 'Catat Peminjaman')

@section('konten')
    <div class="max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <form method="POST" action="{{ route('perpustakaan.peminjaman.store') }}" class="space-y-4">
            @csrf
            @include('master.partials.kesalahan-validasi')

            <div>
                <label for="anggota_id" class="mb-1 block text-sm font-medium text-slate-700">Anggota</label>
                <select id="anggota_id" name="anggota_id" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="">Pilih anggota</option>
                    @foreach ($anggota as $item)
                        <option value="{{ $item->id }}" @selected((int) old('anggota_id') === $item->id)>{{ $item->nomor_anggota }} - {{ $item->nama }} ({{ $item->label_tipe }})</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="buku_id" class="mb-1 block text-sm font-medium text-slate-700">Buku</label>
                <select id="buku_id" name="buku_id" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="">Pilih buku</option>
                    @foreach ($buku as $item)
                        <option value="{{ $item->id }}" @selected((int) old('buku_id') === $item->id)>{{ $item->judul }} - {{ $item->pengarang }} ({{ $item->salinan_tersedia }} tersedia)</option>
                    @endforeach
                </select>
            </div>

            <p class="text-xs text-slate-500">
                Jatuh tempo {{ $pengaturan->lama_pinjam_hari }} hari setelah tanggal pinjam.
                Batas {{ $pengaturan->maks_pinjam }} buku per anggota.
                Denda Rp {{ number_format((float) $pengaturan->denda_per_hari, 0, ',', '.') }} per hari.
            </p>

            <div class="flex gap-2">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Simpan Peminjaman</button>
                <a href="{{ route('perpustakaan.peminjaman.index') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-100">Batal</a>
            </div>
        </form>
    </div>
@endsection
