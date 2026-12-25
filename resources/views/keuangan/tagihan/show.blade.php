@extends('layouts.app')

@section('judul', 'Detail Tagihan')

@section('konten')
    @php $kembali = auth()->user()->isMahasiswa() ? route('keuangan.tagihan-saya.index') : route('keuangan.tagihan.index'); @endphp

    <div class="space-y-4">
        <a href="{{ $kembali }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali ke daftar tagihan</a>

        @include('partials.dokumen-pratinjau')

        <div class="flex flex-wrap gap-2">
            @if (auth()->user()->isMahasiswa() && $qrisAktif && $tagihan->sisa() > 0)
                <form method="POST" action="{{ route('keuangan.qris.mulai', $tagihan) }}">
                    @csrf
                    <button type="submit" class="inline-block rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Bayar QRIS</button>
                </form>
            @endif
            <a href="{{ route('keuangan.tagihan.cetak', $tagihan) }}" target="_blank" rel="noopener"
               class="inline-block rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Cetak Invoice</a>
            <a href="{{ route('keuangan.tagihan.pdf', $tagihan) }}"
               class="inline-block rounded-lg border border-indigo-200 bg-indigo-50 px-4 py-2 text-sm font-semibold text-indigo-700 hover:bg-indigo-100">Unduh Invoice PDF</a>

            @if ($bolehKelola)
                @if ((float) $tagihan->nominal <= 0 && $tagihan->pembayaran->isEmpty())
                    <form method="POST" action="{{ route('keuangan.tagihan.hitung-ulang', $tagihan) }}" class="inline-block">
                        @csrf
                        <button type="submit" class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-2 text-sm font-semibold text-amber-700 hover:bg-amber-100">Hitung Ulang Nominal</button>
                    </form>
                @endif
                <form method="POST" action="{{ route('keuangan.tagihan.update-nominal', $tagihan) }}" class="inline-flex items-center gap-2">
                    @csrf
                    @method('PUT')
                    <input name="nominal" type="number" step="1" min="0" required
                           value="{{ (int) $tagihan->nominal }}"
                           class="w-32 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <button type="submit" class="rounded-lg bg-slate-700 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">Ubah Nominal</button>
                </form>
            @endif
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p class="font-mono text-xs text-slate-500">{{ $tagihan->nomor }}</p>
                    <h2 class="text-lg font-semibold text-slate-900">{{ $tagihan->jenisTagihan?->nama }}</h2>
                    <p class="text-sm text-slate-600">
                        {{ $tagihan->mahasiswa?->nama }} &middot; {{ $tagihan->mahasiswa?->nim }}
                        &middot; {{ $tagihan->mahasiswa?->prodi?->nama }}
                    </p>
                    <p class="mt-1 text-sm text-slate-500">{{ $tagihan->tahunAkademik?->label }}</p>
                </div>
                <div class="text-right">
                    <span class="rounded-full px-3 py-1 text-xs font-semibold
                        @class([
                            'bg-rose-100 text-rose-800' => $tagihan->status === 'belum_bayar',
                            'bg-amber-100 text-amber-800' => $tagihan->status === 'sebagian',
                            'bg-emerald-100 text-emerald-800' => $tagihan->status === 'lunas',
                        ])">
                        {{ $tagihan->label_status }}
                    </span>
                    <p class="mt-2 text-sm text-slate-600">
                        Jatuh tempo {{ $tagihan->jatuh_tempo?->format('d/m/Y') }}
                        @if ($tagihan->lewatJatuhTempo())
                            <span class="block text-xs font-semibold text-rose-600">Lewat jatuh tempo</span>
                        @endif
                    </p>
                </div>
            </div>

            @if ($tagihan->keterangan)
                <p class="mt-3 text-sm text-slate-600">{{ $tagihan->keterangan }}</p>
            @endif
        </div>

        <div class="grid gap-4 lg:grid-cols-2">
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h3 class="mb-3 text-sm font-semibold text-slate-900">Rincian Tagihan</h3>
                <dl class="space-y-2 text-sm">
                    <div class="flex flex-wrap justify-between gap-x-3"><dt class="text-slate-600">Nominal</dt><dd class="font-medium">Rp {{ number_format((float) $tagihan->nominal, 0, ',', '.') }}</dd></div>
                    <div class="flex flex-wrap justify-between gap-x-3">
                        <dt class="text-slate-600">Potongan beasiswa{{ $tagihan->beasiswa ? ' ('.$tagihan->beasiswa->nama.')' : '' }}</dt>
                        <dd class="font-medium text-emerald-700">- Rp {{ number_format((float) $tagihan->potongan, 0, ',', '.') }}</dd>
                    </div>
                    <div class="flex flex-wrap justify-between gap-x-3">
                        <dt class="text-slate-600">Denda keterlambatan</dt>
                        <dd class="font-medium text-rose-700">Rp {{ number_format($tagihan->dendaTerhitung(), 0, ',', '.') }}</dd>
                    </div>
                    <div class="flex flex-wrap justify-between gap-x-3 border-t border-slate-200 pt-2">
                        <dt class="font-semibold text-slate-800">Total</dt>
                        <dd class="font-semibold text-slate-900">Rp {{ number_format($tagihan->total(), 0, ',', '.') }}</dd>
                    </div>
                    <div class="flex flex-wrap justify-between gap-x-3"><dt class="text-slate-600">Sudah dibayar (terverifikasi)</dt><dd class="font-medium">Rp {{ number_format($tagihan->totalDibayar(), 0, ',', '.') }}</dd></div>
                    <div class="flex flex-wrap justify-between gap-x-3"><dt class="font-semibold text-slate-800">Sisa</dt><dd class="font-semibold text-slate-900">Rp {{ number_format($tagihan->sisa(), 0, ',', '.') }}</dd></div>
                </dl>
            </div>

            @if ($bolehKelola && $tagihan->sisa() > 0)
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h3 class="mb-3 text-sm font-semibold text-slate-900">Catat Pembayaran</h3>
                    <form method="POST" action="{{ route('keuangan.pembayaran.store', $tagihan) }}" enctype="multipart/form-data" class="space-y-3">
                        @csrf
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <label for="nominal" class="mb-1 block text-xs font-medium text-slate-500">Nominal (Rp)</label>
                                <input id="nominal" name="nominal" type="number" step="1" min="1" max="{{ (int) $tagihan->sisa() }}" required
                                       value="{{ old('nominal', (int) $tagihan->sisa()) }}"
                                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            </div>
                            <div>
                                <label for="metode" class="mb-1 block text-xs font-medium text-slate-500">Metode</label>
                                <select id="metode" name="metode" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                    @foreach (\App\Models\Pembayaran::METODE as $nilai => $label)
                                        <option value="{{ $nilai }}" @selected(old('metode') === $nilai)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="tanggal_bayar" class="mb-1 block text-xs font-medium text-slate-500">Tanggal Bayar</label>
                                <input id="tanggal_bayar" name="tanggal_bayar" type="date" required max="{{ now()->toDateString() }}"
                                       value="{{ old('tanggal_bayar', now()->toDateString()) }}"
                                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            </div>
                            <div>
                                <label for="nomor_referensi" class="mb-1 block text-xs font-medium text-slate-500">Nomor Referensi</label>
                                <input id="nomor_referensi" name="nomor_referensi" type="text" maxlength="50" required
                                       value="{{ old('nomor_referensi') }}"
                                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            </div>
                        </div>
                        <div>
                            <label for="catatan" class="mb-1 block text-xs font-medium text-slate-500">Catatan (opsional)</label>
                            <input id="catatan" name="catatan" type="text" maxlength="500" value="{{ old('catatan') }}"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label for="bukti" class="mb-1 block text-xs font-medium text-slate-500">Bukti Bayar (opsional, PNG/JPG/PDF, maks 4 MB)</label>
                            <input id="bukti" name="bukti" type="file" accept=".png,.jpg,.jpeg,.pdf"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                            Simpan Pembayaran
                        </button>
                    </form>
                </div>
            @endif
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-5 py-4">
                <h3 class="text-sm font-semibold text-slate-900">Riwayat Pembayaran</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Tanggal</th>
                            <th class="px-5 py-3">Referensi</th>
                            <th class="px-5 py-3">Metode</th>
                            <th class="px-5 py-3">Nominal</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3">Kuitansi</th>
                            @if ($bolehKelola)
                                <th class="px-5 py-3 text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($tagihan->pembayaran as $bayar)
                            <tr>
                                <td class="px-5 py-3 text-slate-600">{{ $bayar->tanggal_bayar?->format('d/m/Y') }}</td>
                                <td class="px-5 py-3 font-mono text-xs text-slate-600">
                                    {{ $bayar->nomor_referensi }}
                                    @if ($bayar->bukti_bayar || $bayar->bukti_bayar_drive_id)
                                        <br><a href="{{ route('keuangan.pembayaran.bukti', $bayar) }}" target="_blank" class="text-xs font-medium text-indigo-700 hover:underline">Lihat bukti</a>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ $bayar->label_metode }}</td>
                                <td class="px-5 py-3 font-medium text-slate-800">Rp {{ number_format((float) $bayar->nominal, 0, ',', '.') }}</td>
                                <td class="px-5 py-3">
                                    <span class="rounded-full px-2 py-0.5 text-xs font-semibold
                                        @class([
                                            'bg-amber-100 text-amber-800' => $bayar->status === 'menunggu',
                                            'bg-emerald-100 text-emerald-800' => $bayar->status === 'terverifikasi',
                                            'bg-rose-100 text-rose-800' => $bayar->status === 'ditolak',
                                        ])">
                                        {{ $bayar->label_status }}
                                    </span>
                                    @if ($bayar->catatan)
                                        <p class="mt-1 text-xs text-slate-500">{{ $bayar->catatan }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    @if ($bayar->kuitansi)
                                        <a href="{{ route('keuangan.kuitansi.show', $bayar->kuitansi) }}"
                                           class="text-xs font-medium text-indigo-700 hover:underline">{{ $bayar->kuitansi->nomor }}</a>
                                    @else
                                        <span class="text-xs text-slate-400">-</span>
                                    @endif
                                </td>
                                @if ($bolehKelola)
                                    <td class="px-5 py-3">
                                        @if ($bayar->status === 'menunggu')
                                            <div class="flex flex-wrap justify-end gap-2">
                                                <form method="POST" action="{{ route('keuangan.pembayaran.verifikasi', $bayar) }}">
                                                    @csrf
                                                    <button type="submit" class="rounded-lg border border-emerald-200 px-3 py-1.5 text-xs font-medium text-emerald-700 hover:bg-emerald-50">Verifikasi</button>
                                                </form>
                                                <form method="POST" action="{{ route('keuangan.pembayaran.tolak', $bayar) }}" class="flex flex-wrap items-center gap-1">
                                                    @csrf
                                                    <input name="catatan" type="text" required placeholder="Alasan" maxlength="500"
                                                           class="w-28 rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                                    <button type="submit" class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-50">Tolak</button>
                                                </form>
                                            </div>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-8 text-center text-slate-500">Belum ada pembayaran.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
