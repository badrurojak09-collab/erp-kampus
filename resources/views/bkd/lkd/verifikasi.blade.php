@extends('layouts.app')

@section('judul', 'Verifikasi LKD')

@section('konten')
    @include('siakad.pindahan._gaya-tabel-kartu')
    <div class="space-y-4">
        @include('master.partials.kesalahan-validasi')

        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <div class="mb-3 flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Verifikasi LKD (Lembar Kinerja Dosen)</h2>
                    <p class="mt-0.5 text-xs text-slate-600 sm:text-sm">
                        Asesor memberi status <strong>Memenuhi</strong> atau <strong>Tidak Memenuhi</strong> beserta catatan dan tanggal verifikasi.
                        Verifikasi yang sudah disimpan mengunci kegiatan untuk dosen. Pemenuhan dihitung maksimal 16 SKS.
                    </p>
                </div>
                <a href="{{ route('bkd.lkd.index') }}"
                   class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
                    Daftar Kegiatan LKD
                </a>
            </div>

            <form method="GET" action="{{ route('bkd.lkd.verifikasi.index') }}" class="flex flex-wrap items-end gap-2">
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

                <div class="w-full sm:w-auto">
                    <label for="status" class="mb-1 block text-xs font-medium text-slate-600">Status Verifikasi</label>
                    <select id="status" name="status" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm sm:w-48">
                        <option value="">Semua Status</option>
                        @foreach ($daftarStatus as $nilai => $label)
                            <option value="{{ $nilai }}" @selected($filter['status'] === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex gap-2">
                    <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Tampilkan</button>
                    <a href="{{ route('bkd.lkd.verifikasi.index') }}" class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Reset</a>
                </div>
            </form>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <h3 class="text-sm font-semibold text-slate-900">Verifikasi Massal</h3>
            <p class="mt-0.5 text-xs text-slate-600">Centang kegiatan di tabel, isi catatan dan tanggal bila perlu, lalu pilih status.</p>
            <form id="form-verifikasi-massal" method="POST" action="{{ route('bkd.lkd.verifikasi.massal') }}" class="mt-3 grid gap-3 sm:grid-cols-3">
                @csrf
                <input type="hidden" name="tahun_akademik_id" value="{{ $filter['tahun_akademik_id'] }}">
                <input type="hidden" name="dosen_id" value="{{ $filter['dosen_id'] }}">
                <input type="hidden" name="status" value="{{ $filter['status'] }}">
                <div>
                    <label for="massal_tanggal" class="mb-1 block text-xs font-medium text-slate-600">Tanggal Verifikasi (opsional)</label>
                    <input id="massal_tanggal" name="tanggal_verifikasi" type="date" value="{{ old('tanggal_verifikasi') }}"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                </div>
                <div class="sm:col-span-2">
                    <label for="massal_catatan" class="mb-1 block text-xs font-medium text-slate-600">Catatan Asesor (opsional)</label>
                    <input id="massal_catatan" name="catatan_asesor" type="text" maxlength="2000" value="{{ old('catatan_asesor') }}"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                </div>
                <div class="flex flex-wrap gap-2 sm:col-span-3">
                    <button type="submit" name="status" value="memenuhi" class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">
                        Tandai Memenuhi
                    </button>
                    <button type="submit" name="status" value="tidak_memenuhi" class="rounded-lg border border-rose-300 bg-rose-50 px-4 py-2 text-sm font-semibold text-rose-800 hover:bg-rose-100">
                        Tandai Tidak Memenuhi
                    </button>
                </div>
            </form>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 bg-slate-50 px-5 py-3">
                <h3 class="text-sm font-semibold text-slate-900">Daftar Kegiatan LKD</h3>
                <span class="text-xs text-slate-500">{{ number_format($daftar->total(), 0, ',', '.') }} kegiatan</span>
            </div>

            <p class="tabel-petunjuk">Geser tabel ke samping untuk melihat seluruh kolom.</p>

            <div class="overflow-x-auto">
                <table class="tabel-kartu min-w-[1080px] text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Pilih</th>
                            <th class="px-4 py-3">Dosen</th>
                            <th class="px-4 py-3">Tahun Akademik</th>
                            <th class="px-4 py-3">Jenis</th>
                            <th class="px-4 py-3">Judul Kegiatan</th>
                            <th class="px-4 py-3 text-right">SKS</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Verifikasi Satu per Satu</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($daftar as $item)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3" data-label="Pilih">
                                    <input type="checkbox" name="ids[]" value="{{ $item->id }}" form="form-verifikasi-massal"
                                           aria-label="Pilih kegiatan {{ $item->judul }}"
                                           class="h-4 w-4 rounded border-slate-300 text-emerald-700">
                                </td>
                                <td class="tabel-kartu-judul px-4 py-3">
                                    <span class="font-medium text-slate-900">{{ $item->dosen?->nama ?? '-' }}</span>
                                    <span class="block font-mono text-[11px] text-slate-500">{{ $item->dosen?->nidn }} &middot; {{ $item->dosen?->prodi?->nama ?? '-' }}</span>
                                </td>
                                <td class="px-4 py-3 text-slate-700" data-label="Tahun Akademik">{{ $item->tahunAkademik?->label ?? '-' }}</td>
                                <td class="px-4 py-3" data-label="Jenis">
                                    <span @class([
                                        'rounded-full px-2 py-0.5 text-xs font-semibold',
                                        'bg-sky-100 text-sky-800' => $item->jenis === 'pendidikan',
                                        'bg-emerald-100 text-emerald-800' => $item->jenis === 'penelitian',
                                        'bg-amber-100 text-amber-800' => $item->jenis === 'pengabdian',
                                        'bg-slate-100 text-slate-700' => $item->jenis === 'penunjang',
                                    ])>{{ $item->label_jenis }}</span>
                                </td>
                                <td class="px-4 py-3" data-label="Judul Kegiatan">
                                    <span class="font-medium text-slate-900">{{ $item->judul }}</span>
                                    <span class="block text-xs text-slate-500">{{ $item->peran }}</span>
                                </td>
                                <td class="px-4 py-3 text-right font-medium text-slate-800" data-label="SKS">{{ number_format((float) $item->jumlah_sks, 2, ',', '.') }}</td>
                                <td class="px-4 py-3" data-label="Status">
                                    <span @class([
                                        'inline-block rounded-full px-2.5 py-1 text-xs font-semibold',
                                        'bg-slate-100 text-slate-700' => $item->status_verifikasi === 'belum',
                                        'bg-emerald-100 text-emerald-800' => $item->status_verifikasi === 'memenuhi',
                                        'bg-rose-100 text-rose-800' => $item->status_verifikasi === 'tidak_memenuhi',
                                    ])>{{ $item->label_status }}</span>
                                    @if ($item->diverifikasi_pada)
                                        <span class="mt-1 block text-[11px] text-slate-500">
                                            {{ $item->diverifikasi_pada->format('d/m/Y') }}{{ $item->verifikator ? ' · '.$item->verifikator->name : '' }}
                                        </span>
                                    @endif
                                    @if ($item->catatan_asesor)
                                        <span class="mt-1 block text-[11px] text-slate-500">{{ $item->catatan_asesor }}</span>
                                    @endif
                                </td>
                                <td class="tabel-kartu-aksi px-4 py-3" data-label="Verifikasi">
                                    <form method="POST" action="{{ route('bkd.lkd.verifikasi', $item) }}" class="space-y-2">
                                        @csrf
                                        <input name="tanggal_verifikasi" type="date" value="{{ $item->diverifikasi_pada?->format('Y-m-d') }}"
                                               aria-label="Tanggal verifikasi {{ $item->judul }}"
                                               class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                                        <input name="catatan_asesor" type="text" maxlength="2000" value="{{ $item->catatan_asesor }}"
                                               placeholder="Catatan asesor"
                                               aria-label="Catatan asesor {{ $item->judul }}"
                                               class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                                        <div class="flex flex-wrap gap-1.5">
                                            <button type="submit" name="status" value="memenuhi"
                                                    class="rounded-lg bg-emerald-700 px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-emerald-800">Memenuhi</button>
                                            <button type="submit" name="status" value="tidak_memenuhi"
                                                    class="rounded-lg border border-rose-300 bg-rose-50 px-2.5 py-1.5 text-xs font-semibold text-rose-800 hover:bg-rose-100">Tidak Memenuhi</button>
                                        </div>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-5 py-10 text-center text-slate-500">Belum ada kegiatan LKD sesuai filter yang dipilih.</td>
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
