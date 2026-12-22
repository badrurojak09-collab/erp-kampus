@extends('layouts.app')

@section('judul', 'Reservasi Buku')

@section('konten')
    <div class="space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <form method="GET" action="{{ route('perpustakaan.reservasi.index') }}" class="flex flex-wrap items-end gap-2">
                <div>
                    <label for="q" class="mb-1 block text-xs font-medium text-slate-500">Cari</label>
                    <input id="q" name="q" type="search" value="{{ $filter['q'] }}" placeholder="Judul buku atau no. anggota" class="w-56 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="status" class="mb-1 block text-xs font-medium text-slate-500">Status</label>
                    <select id="status" name="status" class="w-40 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua</option>
                        @foreach (\App\Models\ReservasiPerpustakaan::STATUS as $kunci => $label)
                            <option value="{{ $kunci }}" @selected($filter['status'] === $kunci)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Tampilkan</button>
            </form>

            <form method="POST" action="{{ route('perpustakaan.reservasi.kedaluwarsa') }}" onsubmit="return confirm('Proses reservasi yang sudah melewati batas waktu ambil?');">
                @csrf
                <button type="submit" class="rounded-lg border border-amber-200 bg-amber-50 px-3.5 py-2 text-sm font-medium text-amber-800 hover:bg-amber-100">Proses Kedaluwarsa</button>
            </form>
        </div>

        @include('master.partials.kesalahan-validasi')

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="mb-3 text-sm font-semibold text-slate-900">Tambah Antrean Reservasi Manual</h2>
            <form method="POST" action="{{ route('perpustakaan.reservasi.store') }}" class="grid gap-3 sm:grid-cols-12">
                @csrf
                <div class="sm:col-span-4">
                    <label for="anggota_id" class="mb-1 block text-xs font-medium text-slate-600">Anggota Aktif</label>
                    <select id="anggota_id" name="anggota_id" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Pilih anggota</option>
                        @foreach ($daftarAnggota as $agt)
                            <option value="{{ $agt->id }}" @selected((int) old('anggota_id') === $agt->id)>{{ $agt->nomor_anggota }} - {{ $agt->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-4">
                    <label for="buku_id" class="mb-1 block text-xs font-medium text-slate-600">Buku (Stok Habis)</label>
                    <select id="buku_id" name="buku_id" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Pilih buku stok habis</option>
                        @foreach ($daftarBukuHabis as $bk)
                            <option value="{{ $bk->id }}" @selected((int) old('buku_id') === $bk->id)>{{ $bk->judul }} ({{ $bk->pengarang }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label for="catatan" class="mb-1 block text-xs font-medium text-slate-600">Catatan</label>
                    <input id="catatan" name="catatan" type="text" maxlength="255" value="{{ old('catatan') }}" placeholder="Opsional" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="flex items-end sm:col-span-2">
                    <button type="submit" class="w-full rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Tambah</button>
                </div>
            </form>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[820px] text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Antrean</th>
                            <th class="px-5 py-3">Anggota</th>
                            <th class="px-5 py-3">Buku</th>
                            <th class="px-5 py-3">Waktu Reservasi</th>
                            <th class="px-5 py-3">Batas Ambil</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($reservasi as $item)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3 font-mono text-xs font-semibold text-slate-700">
                                    {{ $item->urutan_antrean ? '#'.$item->urutan_antrean : '-' }}
                                </td>
                                <td class="px-5 py-3">
                                    <p class="font-medium text-slate-800">{{ $item->anggota?->nama }}</p>
                                    <p class="font-mono text-xs text-slate-500">{{ $item->anggota?->nomor_anggota }}</p>
                                </td>
                                <td class="px-5 py-3">
                                    <p class="font-medium text-slate-800">{{ $item->buku?->judul }}</p>
                                    @if ($item->eksemplar)
                                        <p class="font-mono text-xs text-indigo-700">Eksemplar: {{ $item->eksemplar->kode_inventaris }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-xs text-slate-600">{{ $item->tanggal_reservasi?->format('d/m/Y H:i') ?? $item->created_at?->format('d/m/Y H:i') }}</td>
                                <td class="px-5 py-3 text-xs text-slate-600">{{ $item->batas_ambil?->format('d/m/Y H:i') ?? '-' }}</td>
                                <td class="px-5 py-3">
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold
                                        @class([
                                            'bg-amber-100 text-amber-800' => $item->status === 'menunggu',
                                            'bg-emerald-100 text-emerald-800' => $item->status === 'tersedia',
                                            'bg-indigo-100 text-indigo-800' => $item->status === 'diambil',
                                            'bg-slate-100 text-slate-600' => in_array($item->status, ['batal', 'kedaluwarsa'], true),
                                        ])">
                                        {{ $item->label_status }}
                                    </span>
                                </td>
                                <td class="px-5 py-3">
                                    <div class="flex flex-wrap justify-end gap-2">
                                        @if ($item->status === 'tersedia')
                                            <form method="POST" action="{{ route('perpustakaan.reservasi.ambil', $item) }}" onsubmit="return confirm('Proses reservasi ini menjadi peminjaman?');">
                                                @csrf
                                                <button type="submit" class="rounded-lg bg-emerald-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-800">Proses Pinjam</button>
                                            </form>
                                        @endif
                                        @if (in_array($item->status, ['menunggu', 'tersedia'], true))
                                            <form method="POST" action="{{ route('perpustakaan.reservasi.batal', $item) }}" onsubmit="return confirm('Batalkan reservasi ini?');">
                                                @csrf
                                                <button type="submit" class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-50">Batalkan</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-5 py-10 text-center text-slate-500">Belum ada antrean reservasi.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $reservasi->links() }}
        </div>
    </div>
@endsection
