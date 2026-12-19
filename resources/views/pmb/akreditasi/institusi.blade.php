@extends('layouts.app')

@section('judul', 'Akreditasi Institusi')

@section('konten')
    @php $bisaKelola = $bisaKelola ?? (auth()->user()?->isAdminPmb() || auth()->user()?->isAdminSpmi()); @endphp

    <div class="mb-5 flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 class="text-base font-semibold text-slate-900">Riwayat &amp; Data Akreditasi Institusi</h2>
            <p class="text-xs text-slate-500">Data terbaru dipakai sebagai akreditasi institusi aktif.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('akreditasi.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Kembali</a>
            <a href="{{ route('akreditasi.institusi.persiapan') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Persiapan Reakreditasi</a>
            <a href="{{ route('akreditasi.institusi.create') }}" class="rounded-lg bg-indigo-600 px-3 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Tambah Riwayat</a>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h3 class="mb-4 text-sm font-semibold text-slate-900">Ubah Data Aktif</h3>
            <form method="POST" action="{{ route('akreditasi.institusi.update') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                @method('PUT')

                @include('master.partials.kesalahan-validasi')

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="peringkat" class="mb-1 block text-sm font-medium text-slate-700">Peringkat</label>
                        <select id="peringkat" name="peringkat" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            <option value="">- Pilih peringkat -</option>
                            @foreach (\App\Models\AkreditasiProdi::opsiPeringkat() as $nilai => $label)
                                <option value="{{ $nilai }}" @selected(old('peringkat', $institusi->peringkat) === (string) $nilai)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="lembaga" class="mb-1 block text-sm font-medium text-slate-700">Lembaga</label>
                        <input id="lembaga" name="lembaga" type="text" list="daftar-lembaga-institusi" maxlength="50" required value="{{ old('lembaga', $institusi->lembaga) }}" placeholder="BAN-PT" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <datalist id="daftar-lembaga-institusi">
                            @foreach (\App\Models\AkreditasiProdi::opsiLembaga() as $lembaga)
                                <option value="{{ $lembaga }}"></option>
                            @endforeach
                        </datalist>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="nomor_sk" class="mb-1 block text-sm font-medium text-slate-700">Nomor SK</label>
                        <input id="nomor_sk" name="nomor_sk" type="text" maxlength="100" required value="{{ old('nomor_sk', $institusi->nomor_sk) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="tanggal_sk" class="mb-1 block text-sm font-medium text-slate-700">Tanggal SK</label>
                        <input id="tanggal_sk" name="tanggal_sk" type="date" required value="{{ old('tanggal_sk', $institusi->tanggal_sk?->toDateString()) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="masa_berlaku_akhir" class="mb-1 block text-sm font-medium text-slate-700">Masa Berlaku Akhir</label>
                        <input id="masa_berlaku_akhir" name="masa_berlaku_akhir" type="date" required value="{{ old('masa_berlaku_akhir', $institusi->masa_berlaku_akhir?->toDateString()) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="status" class="mb-1 block text-sm font-medium text-slate-700">Status Data</label>
                        <select id="status" name="status" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            @foreach (\App\Models\AkreditasiProdi::opsiStatus() as $nilai => $label)
                                <option value="{{ $nilai }}" @selected(old('status', $institusi->status ?? 'aktif') === $nilai)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="file_sk" class="mb-1 block text-sm font-medium text-slate-700">Berkas SK (PDF)</label>
                        <input id="file_sk" name="file_sk" type="file" accept=".pdf" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @if ($institusi->file_sk)
                            <a href="{{ asset('uploads/'.$institusi->file_sk) }}" target="_blank" class="text-xs text-indigo-700 hover:underline">Lihat berkas saat ini</a>
                        @endif
                    </div>
                </div>
                <div>
                    <label for="dasar_hukum" class="mb-1 block text-sm font-medium text-slate-700">Dasar Hukum / Rujukan</label>
                    <textarea id="dasar_hukum" name="dasar_hukum" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('dasar_hukum', $institusi->dasar_hukum) }}</textarea>
                </div>
                <div>
                    <label for="keterangan" class="mb-1 block text-sm font-medium text-slate-700">Keterangan</label>
                    <textarea id="keterangan" name="keterangan" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('keterangan', $institusi->keterangan) }}</textarea>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Simpan</button>
                </div>
            </form>
        </div>

        <div class="space-y-6">
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-5 py-4">
                    <h3 class="text-sm font-semibold text-slate-900">Riwayat Akreditasi Institusi</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-4 py-2">Peringkat</th>
                                <th class="px-4 py-2">Lembaga</th>
                                <th class="px-4 py-2">Nomor SK</th>
                                <th class="px-4 py-2">Masa Berlaku</th>
                                <th class="px-4 py-2">Status</th>
                                <th class="px-4 py-2 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($riwayat as $item)
                                <tr>
                                    <td class="px-4 py-2 font-medium text-slate-800">{{ $item->peringkat }}</td>
                                    <td class="px-4 py-2 text-slate-600">{{ $item->lembaga }}</td>
                                    <td class="px-4 py-2 text-slate-600">{{ $item->nomor_sk }}</td>
                                    <td class="px-4 py-2 text-slate-600">{{ $item->masa_berlaku_akhir?->format('d/m/Y') }}</td>
                                    <td class="px-4 py-2"><span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $item->kelas_peringatan }}">{{ $item->label_peringatan }}</span></td>
                                    <td class="px-4 py-2 text-right">
                                        <div class="flex justify-end gap-2">
                                            <a href="{{ route('akreditasi.institusi.item.edit', $item) }}" class="text-xs font-medium text-indigo-700 hover:underline">Ubah</a>
                                            <form method="POST" action="{{ route('akreditasi.institusi.destroy', $item) }}" onsubmit="return confirm('Hapus riwayat akreditasi institusi ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-xs font-medium text-rose-700 hover:underline">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="px-4 py-6 text-center text-slate-500">Belum ada riwayat.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h3 class="text-sm font-semibold text-slate-900">Ringkasan Persiapan Reakreditasi</h3>
                <dl class="mt-3 grid grid-cols-2 gap-3 text-sm">
                    <div>
                        <dt class="text-xs text-slate-500">Kelengkapan Borang/LED</dt>
                        <dd class="text-2xl font-bold text-indigo-600">{{ $persiapan['persentase_kelengkapan'] }}%</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Pemenuhan Butir</dt>
                        <dd class="text-2xl font-bold text-emerald-600">{{ $persiapan['persentase_butir'] }}%</dd>
                    </div>
                </dl>
                <a href="{{ route('akreditasi.institusi.persiapan') }}" class="mt-3 inline-block text-sm font-medium text-indigo-600 hover:text-indigo-800">Kelola borang &amp; butir</a>
            </div>
        </div>
    </div>
@endsection
