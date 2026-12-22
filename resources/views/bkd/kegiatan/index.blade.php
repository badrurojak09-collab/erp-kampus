@extends('layouts.app')

@section('judul', 'Kegiatan BKD')

@section('konten')
    <div class="space-y-4">
        @include('master.partials.kesalahan-validasi')

        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <div class="mb-3 flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Kegiatan BKD Dosen</h2>
                    <p class="mt-0.5 text-xs text-slate-600 sm:text-sm">
                        Catat kegiatan penelitian, pengabdian masyarakat, dan penunjang untuk Lembar BKD.
                    </p>
                </div>
                <a href="{{ route('bkd-kegiatan.create') }}"
                   class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">
                    Tambah Kegiatan
                </a>
            </div>

            <form method="GET" action="{{ route('bkd-kegiatan.index') }}" class="flex flex-wrap items-end gap-2">
                <div class="w-full sm:w-auto">
                    <label for="tahun_akademik_id" class="mb-1 block text-xs font-medium text-slate-600">Tahun Akademik</label>
                    <select id="tahun_akademik_id" name="tahun_akademik_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm sm:w-52">
                        <option value="">Semua Tahun Akademik</option>
                        @foreach ($tahunAkademik as $item)
                            <option value="{{ $item->id }}" @selected($filter['tahun_akademik_id'] === $item->id)>
                                {{ $item->label }}{{ $item->is_aktif ? ' (Aktif)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                @if ($bolehPilihDosen)
                    <div class="w-full sm:w-auto">
                        <label for="dosen_id" class="mb-1 block text-xs font-medium text-slate-600">Dosen</label>
                        <select id="dosen_id" name="dosen_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm sm:w-52">
                            <option value="">Semua Dosen</option>
                            @foreach ($daftarDosen as $item)
                                <option value="{{ $item->id }}" @selected($filter['dosen_id'] === $item->id)>
                                    {{ $item->nama }} ({{ $item->nidn }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div class="w-full sm:w-auto">
                    <label for="jenis" class="mb-1 block text-xs font-medium text-slate-600">Jenis</label>
                    <select id="jenis" name="jenis" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm sm:w-44">
                        <option value="">Semua Jenis</option>
                        @foreach ($daftarJenis as $nilai => $label)
                            <option value="{{ $nilai }}" @selected($filter['jenis'] === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="w-full sm:w-auto">
                    <label for="cari" class="mb-1 block text-xs font-medium text-slate-600">Cari</label>
                    <input id="cari" name="cari" type="text" value="{{ $filter['cari'] }}" placeholder="Judul, peran, keterangan..."
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm sm:w-52">
                </div>

                <div class="flex gap-2">
                    <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Tampilkan</button>
                    <a href="{{ route('bkd-kegiatan.index') }}" class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Reset</a>
                </div>
            </form>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 bg-slate-50 px-5 py-3">
                <h3 class="text-sm font-semibold text-slate-900">Daftar Kegiatan BKD</h3>
                <span class="text-xs text-slate-500">{{ number_format($daftar->total(), 0, ',', '.') }} kegiatan</span>
            </div>

            <p class="tabel-petunjuk">Geser tabel ke samping untuk melihat seluruh kolom.</p>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[980px] text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Dosen</th>
                            <th class="px-4 py-3">Tahun Akademik</th>
                            <th class="px-4 py-3">Jenis</th>
                            <th class="px-4 py-3">Judul Kegiatan</th>
                            <th class="px-4 py-3">Peran</th>
                            <th class="px-4 py-3 text-right">SKS</th>
                            <th class="px-4 py-3">Bukti</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($daftar as $item)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3">
                                    <span class="font-medium text-slate-900">{{ $item->dosen?->nama ?? '-' }}</span>
                                    <span class="block font-mono text-[11px] text-slate-500">{{ $item->dosen?->nidn }} &middot; {{ $item->dosen?->prodi?->nama ?? '-' }}</span>
                                </td>
                                <td class="px-4 py-3 text-slate-700">{{ $item->tahunAkademik?->label ?? '-' }}</td>
                                <td class="px-4 py-3">
                                    <span @class([
                                        'rounded-full px-2 py-0.5 text-xs font-semibold',
                                        'bg-emerald-100 text-emerald-800' => $item->jenis === 'penelitian',
                                        'bg-amber-100 text-amber-800' => $item->jenis === 'pengabdian',
                                        'bg-slate-100 text-slate-700' => $item->jenis === 'penunjang',
                                    ])>{{ $item->label_jenis }}</span>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="font-medium text-slate-900">{{ $item->judul }}</span>
                                    @if ($item->keterangan)
                                        <span class="block text-[11px] text-slate-500">{{ \Illuminate\Support\Str::limit($item->keterangan, 90) }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-slate-700">{{ $item->peran }}</td>
                                <td class="px-4 py-3 text-right font-medium text-slate-800">{{ number_format((float) $item->jumlah_sks, 2, ',', '.') }}</td>
                                <td class="px-4 py-3">
                                    @if ($item->file_bukti)
                                        <a href="{{ $item->bukti_url }}" target="_blank" rel="noopener" class="text-xs font-semibold text-emerald-700 hover:underline">Lihat Bukti</a>
                                    @else
                                        <span class="text-xs text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="flex flex-wrap justify-end gap-2">
                                        <a href="{{ route('bkd-kegiatan.edit', $item) }}"
                                           class="rounded-lg border border-slate-300 px-3 py-1 text-xs font-medium text-slate-700 hover:bg-slate-100">Ubah</a>
                                        <form method="POST" action="{{ route('bkd-kegiatan.destroy', $item) }}"
                                              onsubmit="return confirm('Hapus kegiatan BKD ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-lg border border-rose-200 px-3 py-1 text-xs font-medium text-rose-700 hover:bg-rose-50">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-5 py-10 text-center text-slate-500">Belum ada kegiatan BKD sesuai filter yang dipilih.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($daftar->hasPages())
                <div class="border-t border-slate-100 px-5 py-3">{{ $daftar->links() }}</div>
            @endif
        </div>
    </div>
@endsection
