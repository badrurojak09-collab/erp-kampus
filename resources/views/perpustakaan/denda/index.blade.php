@extends('layouts.app')

@section('judul', 'Denda & Blokir Anggota')

@section('konten')
    <div class="space-y-4">
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-medium text-slate-500">Denda Belum Lunas</p>
                <p class="mt-1 text-xl font-bold text-rose-700">Rp {{ number_format($ringkasan['belum_lunas'], 0, ',', '.') }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-medium text-slate-500">Total Sudah Dibayar</p>
                <p class="mt-1 text-xl font-bold text-emerald-700">Rp {{ number_format($ringkasan['dibayar'], 0, ',', '.') }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-medium text-slate-500">Total Dibebaskan</p>
                <p class="mt-1 text-xl font-bold text-slate-700">Rp {{ number_format($ringkasan['dibebaskan'], 0, ',', '.') }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-medium text-slate-500">Anggota Diblokir</p>
                <p class="mt-1 text-xl font-bold text-amber-700">{{ $ringkasan['diblokir'] }}</p>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-slate-600">
            <p>
                Tarif Rp {{ number_format((float) $pengaturan->denda_per_hari, 0, ',', '.') }}/hari &middot;
                Maks. denda Rp {{ number_format($pengaturan->denda_maksimal_efektif, 0, ',', '.') }} &middot;
                Auto-blokir: denda &gt; Rp {{ number_format($pengaturan->blokir_denda_melebihi_efektif, 0, ',', '.') }} atau terlambat &gt; {{ $pengaturan->blokir_terlambat_hari_efektif }} hari.
            </p>
            <form method="POST" action="{{ route('perpustakaan.anggota.cek-blokir') }}">
                @csrf
                <button type="submit" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 font-medium text-slate-700 hover:bg-slate-100">Evaluasi Blokir Otomatis</button>
            </form>
        </div>

        @include('master.partials.kesalahan-validasi')

        @if ($anggotaDiblokir->isNotEmpty())
            <div class="overflow-hidden rounded-2xl border border-rose-200 bg-white shadow-sm">
                <div class="border-b border-rose-100 bg-rose-50 px-5 py-3">
                    <h2 class="text-sm font-semibold text-rose-900">Daftar Anggota Diblokir ({{ $anggotaDiblokir->count() }})</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[680px] text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-5 py-3">Anggota</th>
                                <th class="px-5 py-3">Alasan Blokir</th>
                                <th class="px-5 py-3">Diblokir Pada</th>
                                <th class="px-5 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($anggotaDiblokir as $agt)
                                <tr>
                                    <td class="px-5 py-3">
                                        <p class="font-medium text-slate-800">{{ $agt->nama }}</p>
                                        <p class="font-mono text-xs text-slate-500">{{ $agt->nomor_anggota }}</p>
                                    </td>
                                    <td class="px-5 py-3 text-xs text-slate-700">
                                        {{ $agt->alasan_blokir ?: ($agt->catatan ?: 'Diblokir oleh pustakawan') }}
                                        @if ($agt->diblokir_otomatis)
                                            <span class="ml-1 rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-semibold text-amber-800">Otomatis</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3 text-xs text-slate-500">{{ $agt->diblokir_pada?->format('d/m/Y H:i') ?? '-' }}</td>
                                    <td class="px-5 py-3 text-right">
                                        <form method="POST" action="{{ route('perpustakaan.anggota.buka-blokir', $agt) }}" onsubmit="return confirm('Buka blokir anggota ini?');">
                                            @csrf
                                            <button type="submit" class="rounded-lg bg-emerald-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-800">Buka Blokir</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        <div class="flex flex-wrap items-end justify-between gap-3">
            <form method="GET" action="{{ route('perpustakaan.denda.index') }}" class="flex flex-wrap items-end gap-2">
                <div>
                    <label for="q" class="mb-1 block text-xs font-medium text-slate-500">Cari</label>
                    <input id="q" name="q" type="search" value="{{ $filter['q'] }}" placeholder="Judul buku atau no. anggota" class="w-56 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="status" class="mb-1 block text-xs font-medium text-slate-500">Status Denda</label>
                    <select id="status" name="status" class="w-44 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua</option>
                        <option value="belum_lunas" @selected($filter['status'] === 'belum_lunas')>Belum Lunas</option>
                        <option value="sebagian" @selected($filter['status'] === 'sebagian')>Dibayar Sebagian</option>
                        <option value="lunas" @selected($filter['status'] === 'lunas')>Lunas</option>
                        <option value="dibebaskan" @selected($filter['status'] === 'dibebaskan')>Dibebaskan</option>
                    </select>
                </div>
                <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Tampilkan</button>
            </form>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[900px] text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Anggota</th>
                            <th class="px-5 py-3">Buku</th>
                            <th class="px-5 py-3">Total Denda</th>
                            <th class="px-5 py-3">Dibayar / Sisa</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($daftarDenda as $item)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3">
                                    <p class="font-medium text-slate-800">{{ $item->anggota?->nama }}</p>
                                    <p class="font-mono text-xs text-slate-500">{{ $item->anggota?->nomor_anggota }}</p>
                                </td>
                                <td class="px-5 py-3">
                                    <p class="font-medium text-slate-800">{{ $item->buku?->judul }}</p>
                                    <p class="text-xs text-slate-500">Kembali: {{ $item->tanggal_kembali?->format('d/m/Y') ?? '-' }}</p>
                                    @if ($item->pembayaranDenda->isNotEmpty())
                                        <details class="mt-1">
                                            <summary class="cursor-pointer text-[11px] font-semibold text-indigo-700 hover:underline">
                                                Riwayat bayar ({{ $item->pembayaranDenda->count() }})
                                            </summary>
                                            <ul class="mt-1 space-y-0.5 text-[11px] text-slate-600">
                                                @foreach ($item->pembayaranDenda as $bayar)
                                                    <li>
                                                        {{ $bayar->tanggal_bayar?->format('d/m/Y') }} &middot;
                                                        Rp {{ number_format((float) $bayar->jumlah, 0, ',', '.') }}
                                                        ({{ $bayar->label_metode }})
                                                        @if ($bayar->penerima) - {{ $bayar->penerima->name }} @endif
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </details>
                                    @endif
                                </td>
                                <td class="px-5 py-3 font-semibold text-slate-800">Rp {{ number_format((float) $item->denda, 0, ',', '.') }}</td>
                                <td class="px-5 py-3 text-xs">
                                    <p class="text-emerald-700">Bayar: Rp {{ number_format((float) $item->denda_dibayar, 0, ',', '.') }}</p>
                                    <p class="{{ $item->sisa_denda > 0 ? 'font-semibold text-rose-700' : 'text-slate-500' }}">
                                        Sisa: Rp {{ number_format($item->sisa_denda, 0, ',', '.') }}
                                    </p>
                                </td>
                                <td class="px-5 py-3">
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold
                                        @class([
                                            'bg-emerald-100 text-emerald-800' => in_array($item->status_denda, ['lunas', 'dibebaskan'], true),
                                            'bg-amber-100 text-amber-800' => $item->status_denda === 'sebagian',
                                            'bg-rose-100 text-rose-800' => $item->status_denda === 'belum_lunas',
                                        ])">
                                        {{ $item->label_status_denda }}
                                    </span>
                                    @if ($item->denda_dibebaskan && $item->alasan_pembebasan_denda)
                                        <p class="mt-1 text-[11px] text-slate-500">Alasan: {{ $item->alasan_pembebasan_denda }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    @if ($item->sisa_denda > 0 && ! $item->denda_dibebaskan)
                                        <div class="flex flex-wrap justify-end gap-2">
                                            <details class="inline-block text-left">
                                                <summary class="cursor-pointer list-none rounded-lg bg-emerald-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-800">Bayar</summary>
                                                <form method="POST" action="{{ route('perpustakaan.denda.bayar', $item) }}" class="mt-2 flex flex-col gap-2 rounded-xl border border-slate-200 bg-slate-50 p-3 sm:min-w-[230px]">
                                                    @csrf
                                                    <input name="jumlah" type="number" min="1" max="{{ (int) ceil($item->sisa_denda) }}" step="1" value="{{ (int) $item->sisa_denda }}" required class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                                                    <select name="metode" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                                                        @foreach (\App\Models\PembayaranDendaPerpustakaan::METODE as $kunci => $label)
                                                            <option value="{{ $kunci }}">{{ $label }}</option>
                                                        @endforeach
                                                    </select>
                                                    <input name="tanggal_bayar" type="date" value="{{ today()->toDateString() }}" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                                                    <input name="catatan" type="text" maxlength="255" placeholder="Catatan (opsional)" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                                                    <button type="submit" class="rounded-lg bg-emerald-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-800">Catat Pembayaran</button>
                                                </form>
                                            </details>
                                            <details class="inline-block text-left">
                                                <summary class="cursor-pointer list-none rounded-lg border border-amber-200 bg-amber-50 px-3 py-1.5 text-xs font-medium text-amber-800 hover:bg-amber-100">Bebaskan</summary>
                                                <form method="POST" action="{{ route('perpustakaan.denda.bebaskan', $item) }}" class="mt-2 flex flex-col gap-2 rounded-xl border border-slate-200 bg-slate-50 p-3 sm:min-w-[230px]">
                                                    @csrf
                                                    <input name="alasan" type="text" maxlength="255" required placeholder="Alasan pembebasan (wajib)" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                                                    <button type="submit" class="rounded-lg bg-amber-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-amber-700">Bebaskan Denda</button>
                                                </form>
                                            </details>
                                        </div>
                                    @else
                                        <span class="block text-right text-xs text-slate-400">Selesai</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-10 text-center text-slate-500">Belum ada catatan denda.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $daftarDenda->links() }}
        </div>
    </div>
@endsection
