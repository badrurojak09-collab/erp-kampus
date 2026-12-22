@extends('layouts.app')

@section('judul', 'Anggota Perpustakaan')

@section('konten')
    <div class="space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <form method="GET" action="{{ route('perpustakaan.anggota.index') }}" class="flex flex-wrap items-end gap-2">
                <div>
                    <label for="q" class="mb-1 block text-xs font-medium text-slate-500">Cari</label>
                    <input id="q" name="q" type="search" value="{{ $kataKunci }}" placeholder="No. anggota, nama, NIM/NIDN" class="w-56 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="tipe" class="mb-1 block text-xs font-medium text-slate-500">Tipe</label>
                    <select id="tipe" name="tipe" class="w-36 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua</option>
                        @foreach (\App\Models\AnggotaPerpustakaan::TIPE as $nilai => $label)
                            <option value="{{ $nilai }}" @selected($tipeTerpilih === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="status" class="mb-1 block text-xs font-medium text-slate-500">Status</label>
                    <select id="status" name="status" class="w-36 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua</option>
                        @foreach (\App\Models\AnggotaPerpustakaan::STATUS as $nilai => $label)
                            <option value="{{ $nilai }}" @selected($statusTerpilih === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Tampilkan</button>
            </form>

            <div class="flex flex-wrap gap-2">
                <form method="POST" action="{{ route('perpustakaan.anggota.sinkron') }}" onsubmit="return confirm('Tambahkan semua mahasiswa aktif yang belum menjadi anggota perpustakaan?');">
                    @csrf
                    <input type="hidden" name="mode" value="mahasiswa">
                    <button type="submit" class="rounded-lg border border-indigo-200 bg-indigo-50 px-3.5 py-2 text-sm font-medium text-indigo-800 hover:bg-indigo-100">Sinkron Mahasiswa</button>
                </form>
                <form method="POST" action="{{ route('perpustakaan.anggota.sinkron') }}" onsubmit="return confirm('Tambahkan semua dosen aktif yang belum menjadi anggota perpustakaan?');">
                    @csrf
                    <input type="hidden" name="mode" value="dosen">
                    <button type="submit" class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Sinkron Dosen</button>
                </form>
                <a href="{{ route('perpustakaan.anggota.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Tambah Anggota</a>
            </div>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[820px] text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">No. Anggota</th>
                            <th class="px-5 py-3">Nama &amp; Identitas</th>
                            <th class="px-5 py-3">Tipe</th>
                            <th class="px-5 py-3">Masa Berlaku</th>
                            <th class="px-5 py-3">Pinjaman</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($anggota as $item)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3 font-mono text-xs font-semibold text-slate-700">{{ $item->nomor_anggota }}</td>
                                <td class="px-5 py-3">
                                    <p class="font-medium text-slate-900">{{ $item->nama }}</p>
                                    <p class="text-xs text-slate-500">{{ $item->identitas }} &middot; {{ $item->unit }}</p>
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->label_tipe }}</td>
                                <td class="px-5 py-3 text-xs text-slate-600">
                                    @if ($item->masa_berlaku)
                                        <span class="{{ $item->isKadaluarsa() ? 'font-semibold text-rose-700' : '' }}">{{ $item->masa_berlaku->format('d/m/Y') }}</span>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->pinjaman_aktif }}</td>
                                <td class="px-5 py-3">
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold
                                        @class([
                                            'bg-emerald-100 text-emerald-800' => $item->status_efektif === 'aktif',
                                            'bg-rose-100 text-rose-800' => $item->status_efektif === 'blokir',
                                            'bg-slate-100 text-slate-600' => $item->status_efektif === 'nonaktif',
                                        ])">
                                        {{ $item->label_status }}
                                    </span>
                                </td>
                                <td class="px-5 py-3">
                                    <div class="flex flex-wrap justify-end gap-2">
                                        @if ($item->status_efektif === 'blokir')
                                            <form method="POST" action="{{ route('perpustakaan.anggota.buka-blokir', $item) }}" onsubmit="return confirm('Buka blokir anggota ini?');">
                                                @csrf
                                                <button type="submit" class="rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-medium text-emerald-800 hover:bg-emerald-100">Buka Blokir</button>
                                            </form>
                                        @endif
                                        <a href="{{ route('perpustakaan.anggota.kartu', $item) }}" target="_blank" class="rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-1.5 text-xs font-medium text-indigo-800 hover:bg-indigo-100">Kartu PDF</a>
                                        <a href="{{ route('perpustakaan.anggota.edit', $item) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Ubah</a>
                                        <form method="POST" action="{{ route('perpustakaan.anggota.destroy', $item) }}" onsubmit="return confirm('Hapus anggota ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-50">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-5 py-10 text-center text-slate-500">Belum ada anggota perpustakaan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $anggota->links() }}
        </div>
    </div>
@endsection
