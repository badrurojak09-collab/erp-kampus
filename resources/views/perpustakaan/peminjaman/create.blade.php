@extends('layouts.app')

@section('judul', 'Catat Peminjaman')

@section('konten')
    <div class="max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <form method="POST" action="{{ route('perpustakaan.peminjaman.store') }}" class="space-y-4">
            @csrf
            @include('master.partials.kesalahan-validasi')

            <div>
                <label for="anggota_id" class="mb-1 block text-sm font-medium text-slate-700">Anggota Aktif</label>
                <select id="anggota_id" name="anggota_id" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="">Pilih anggota</option>
                    @foreach ($anggota as $item)
                        <option value="{{ $item->id }}" @selected((int) old('anggota_id') === $item->id)>{{ $item->nomor_anggota }} - {{ $item->nama }} ({{ $item->label_tipe }})</option>
                    @endforeach
                </select>
            </div>

            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 space-y-3">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-600">Pilih Koleksi (Scan Eksemplar atau Pilih Buku)</p>

                <div>
                    <label for="kode_inventaris" class="mb-1 block text-sm font-medium text-slate-700">Scan / Ketik Kode Inventaris Eksemplar</label>
                    <input id="kode_inventaris" name="kode_inventaris" type="text" list="daftar-kode-inventaris" maxlength="60"
                           value="{{ old('kode_inventaris') }}" placeholder="Contoh: INV-0001-001"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm">
                    <datalist id="daftar-kode-inventaris">
                        @foreach ($eksemplarTersedia as $eks)
                            <option value="{{ $eks->kode_inventaris }}">{{ $eks->buku?->judul }}</option>
                        @endforeach
                    </datalist>
                    <p class="mt-1 text-xs text-slate-500">Bila diisi, buku akan terdeteksi otomatis dari kode inventaris eksemplar.</p>
                </div>

                <div>
                    <label for="buku_id" class="mb-1 block text-sm font-medium text-slate-700">Atau Pilih Buku Tersedia</label>
                    <select id="buku_id" name="buku_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Pilih buku</option>
                        @foreach ($buku as $item)
                            <option value="{{ $item->id }}" @selected((int) old('buku_id') === $item->id)>{{ $item->judul }} - {{ $item->pengarang }} ({{ $item->salinan_tersedia }} tersedia)</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label for="catatan" class="mb-1 block text-sm font-medium text-slate-700">Catatan (opsional)</label>
                <input id="catatan" name="catatan" type="text" maxlength="255" value="{{ old('catatan') }}" placeholder="Catatan kondisi atau keterangan pinjaman" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <p class="text-xs text-slate-500">
                Jatuh tempo {{ $pengaturan->lama_pinjam_hari }} hari setelah tanggal pinjam.
                Batas {{ $pengaturan->maks_pinjam }} buku per anggota.
                Maksimal perpanjangan {{ $pengaturan->maks_perpanjangan_efektif }} kali.
                Denda Rp {{ number_format((float) $pengaturan->denda_per_hari, 0, ',', '.') }}/hari
                (maks. Rp {{ number_format($pengaturan->denda_maksimal_efektif, 0, ',', '.') }}).
            </p>

            <div class="flex flex-wrap gap-2">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Simpan Peminjaman</button>
                <a href="{{ route('perpustakaan.peminjaman.index') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-100">Batal</a>
            </div>
        </form>
    </div>
@endsection
