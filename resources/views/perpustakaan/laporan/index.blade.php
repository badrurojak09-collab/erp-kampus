@extends('layouts.app')

@section('judul', 'Laporan Perpustakaan')

@section('konten')
    <div class="space-y-4">
        {{-- Pilihan 6 Laporan --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-3 shadow-sm">
            <div class="flex gap-2 overflow-x-auto pb-1" role="tablist" aria-label="Jenis laporan perpustakaan">
                @foreach ($daftarJenis as $kunci => $meta)
                    @php
                        $aktif = $jenis === $kunci;
                        $paramsTab = [
                            'jenis' => $kunci,
                            'dari' => $filter['dari'],
                            'sampai' => $filter['sampai'],
                        ];
                        if ($filter['kategori'] !== '') {
                            $paramsTab['kategori'] = $filter['kategori'];
                        }
                    @endphp
                    <a href="{{ route('perpustakaan.laporan.index', $paramsTab) }}"
                       role="tab"
                       aria-selected="{{ $aktif ? 'true' : 'false' }}"
                       @class([
                           'inline-flex shrink-0 items-center gap-1.5 rounded-xl border px-3.5 py-2 text-xs font-semibold transition sm:text-sm',
                           'border-indigo-700 bg-indigo-600 text-white shadow-sm' => $aktif,
                           'border-slate-200 bg-slate-50 text-slate-700 hover:border-indigo-300 hover:bg-indigo-50 hover:text-indigo-800' => ! $aktif,
                       ])>
                        @switch($kunci)
                            @case('koleksi')
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20" />
                                    <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z" />
                                </svg>
                                @break
                            @case('populer')
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M3 3v18h18" />
                                    <path d="m7 14 4-4 4 3 5-6" />
                                </svg>
                                @break
                            @case('peminjaman_aktif')
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M8 7h12M8 12h12M8 17h12M4 7h.01M4 12h.01M4 17h.01" />
                                </svg>
                                @break
                            @case('keterlambatan')
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="12" cy="12" r="9" />
                                    <path d="M12 7v5l3 2" />
                                </svg>
                                @break
                            @case('sirkulasi_bulanan')
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect x="3" y="4" width="18" height="18" rx="2" />
                                    <path d="M16 2v4M8 2v4M3 10h18" />
                                </svg>
                                @break
                            @case('denda')
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect x="2" y="6" width="20" height="12" rx="2" />
                                    <circle cx="12" cy="12" r="2.5" />
                                </svg>
                                @break
                        @endswitch
                        <span>{{ $meta['singkat'] }}</span>
                    </a>
                @endforeach
            </div>
        </div>

        {{-- Deskripsi & Filter + Tombol Ekspor --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <div class="mb-3 flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">{{ $infoJenis['label'] }}</h2>
                    <p class="mt-0.5 text-xs text-slate-600 sm:text-sm">{{ $infoJenis['deskripsi'] }}</p>
                    @if ($jenis === 'koleksi')
                        <p class="mt-1 text-[11px] text-slate-500">Rentang tanggal disimpan saat berpindah tab; daftar koleksi menampilkan kondisi stok terkini.</p>
                    @elseif ($jenis === 'denda')
                        <p class="mt-1 text-[11px] text-slate-500">
                            Tarif Rp {{ number_format((float) $pengaturan->denda_per_hari, 0, ',', '.') }}/hari &middot;
                            Maks. denda Rp {{ number_format($pengaturan->denda_maksimal_efektif, 0, ',', '.') }}.
                            Filter metode hanya menyaring rincian pembayaran denda terbayar.
                        </p>
                    @elseif ($jenis === 'keterlambatan')
                        <p class="mt-1 text-[11px] text-slate-500">
                            Rentang tanggal mengacu pada tanggal jatuh tempo. Tarif denda berjalan Rp {{ number_format((float) $pengaturan->denda_per_hari, 0, ',', '.') }}/hari (maks. Rp {{ number_format($pengaturan->denda_maksimal_efektif, 0, ',', '.') }}).
                        </p>
                    @endif
                </div>

                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('perpustakaan.laporan.ekspor.xlsx', $filter) }}"
                       class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-300 bg-emerald-50 px-3.5 py-2 text-xs font-semibold text-emerald-800 hover:bg-emerald-100 sm:text-sm">
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 3v12m0 0-4-4m4 4 4-4" />
                            <path d="M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2" />
                        </svg>
                        Ekspor Excel (.xlsx)
                    </a>
                    <a href="{{ route('perpustakaan.laporan.ekspor.csv', $filter) }}"
                       class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100 sm:text-sm">
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z" />
                            <path d="M14 2v6h6M8 13h8M8 17h5" />
                        </svg>
                        Ekspor CSV
                    </a>
                </div>
            </div>

            <form method="GET" action="{{ route('perpustakaan.laporan.index') }}" class="flex flex-wrap items-end gap-2">
                <input type="hidden" name="jenis" value="{{ $jenis }}">

                <div>
                    <label for="dari" class="mb-1 block text-xs font-medium text-slate-600">Dari Tanggal</label>
                    <input id="dari" name="dari" type="date" value="{{ $filter['dari'] }}"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm sm:w-auto">
                </div>

                <div>
                    <label for="sampai" class="mb-1 block text-xs font-medium text-slate-600">Sampai Tanggal</label>
                    <input id="sampai" name="sampai" type="date" value="{{ $filter['sampai'] }}"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm sm:w-auto">
                </div>

                <div>
                    <label for="kategori" class="mb-1 block text-xs font-medium text-slate-600">Kategori</label>
                    <select id="kategori" name="kategori" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm sm:w-48">
                        <option value="">Semua Kategori</option>
                        @foreach ($daftarKategori as $kat)
                            <option value="{{ $kat->id }}" @selected($filter['kategori'] === (string) $kat->id)>{{ $kat->label_lengkap }}</option>
                        @endforeach
                        @foreach ($kategoriTeks as $teks)
                            <option value="{{ $teks }}" @selected($filter['kategori'] === $teks)>{{ $teks }}</option>
                        @endforeach
                    </select>
                </div>

                @if ($opsiStatus !== null)
                    <div>
                        <label for="status" class="mb-1 block text-xs font-medium text-slate-600">{{ $opsiStatus['label'] }}</label>
                        <select id="status" name="status" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm sm:w-48">
                            <option value="">Semua</option>
                            @foreach ($opsiStatus['opsi'] as $nilaiOpsi => $labelOpsi)
                                <option value="{{ $nilaiOpsi }}" @selected($filter['status'] === $nilaiOpsi)>{{ $labelOpsi }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div class="flex gap-2">
                    <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">
                        Tampilkan
                    </button>
                    <a href="{{ route('perpustakaan.laporan.index', ['jenis' => $jenis]) }}"
                       class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        @include('master.partials.kesalahan-validasi')

        {{-- Ringkasan Angka di Atas Tabel --}}
        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($ringkasan as $kartu)
                <div class="dashboard-stat rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ $kartu['label'] }}</p>
                    <p @class([
                        'mt-1 text-xl font-bold sm:text-2xl',
                        'text-indigo-700' => $kartu['aksen'] === 'indigo',
                        'text-emerald-700' => $kartu['aksen'] === 'emerald',
                        'text-rose-700' => $kartu['aksen'] === 'rose',
                        'text-amber-700' => $kartu['aksen'] === 'amber',
                        'text-slate-900' => ! in_array($kartu['aksen'], ['indigo', 'emerald', 'rose', 'amber'], true),
                    ])>{{ $kartu['nilai'] }}</p>
                    @if (! empty($kartu['keterangan']))
                        <p class="mt-0.5 text-xs text-slate-500">{{ $kartu['keterangan'] }}</p>
                    @endif
                </div>
            @endforeach
        </div>

        {{-- Tabel Laporan --}}
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 bg-slate-50 px-5 py-3">
                <h3 class="text-sm font-semibold text-slate-900">
                    {{ $jenis === 'denda' ? 'Daftar Denda Terbayar' : $infoJenis['label'] }}
                </h3>
                <span class="text-xs text-slate-500">
                    @if ($jenis !== 'koleksi')
                        Periode {{ \Illuminate\Support\Carbon::parse($filter['dari'])->format('d/m/Y') }} &ndash; {{ \Illuminate\Support\Carbon::parse($filter['sampai'])->format('d/m/Y') }} &middot;
                    @endif
                    @if ($data instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator)
                        {{ number_format($data->total(), 0, ',', '.') }} baris
                    @else
                        {{ number_format($data->count(), 0, ',', '.') }} bulan
                    @endif
                </span>
            </div>

            <p class="tabel-petunjuk">Geser tabel ke samping untuk melihat seluruh kolom.</p>

            <div class="overflow-x-auto">
                @switch($jenis)
                    @case('koleksi')
                        <table class="w-full min-w-[820px] text-left text-sm">
                            <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th class="px-4 py-3">Judul</th>
                                    <th class="px-4 py-3">Kategori</th>
                                    <th class="px-4 py-3">Pengarang</th>
                                    <th class="px-4 py-3">Penerbit</th>
                                    <th class="px-4 py-3 text-center">Tahun</th>
                                    <th class="px-4 py-3 text-right">Eksemplar</th>
                                    <th class="px-4 py-3 text-right">Tersedia</th>
                                    <th class="px-4 py-3 text-right">Dipinjam</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse ($data as $buku)
                                    @php $stok = $laporanService->stokBuku($buku); @endphp
                                    <tr>
                                        <td class="px-4 py-3 font-medium text-slate-900">
                                            {{ $buku->judul }}
                                            @if ($buku->isbn)
                                                <span class="block font-mono text-[11px] font-normal text-slate-500">{{ $buku->isbn }}</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-slate-600">{{ $buku->label_kategori }}</td>
                                        <td class="px-4 py-3 text-slate-700">{{ $buku->pengarang }}</td>
                                        <td class="px-4 py-3 text-slate-600">{{ $buku->penerbit ?? '-' }}</td>
                                        <td class="px-4 py-3 text-center text-slate-600">{{ $buku->tahun ?? '-' }}</td>
                                        <td class="px-4 py-3 text-right font-medium text-slate-800">{{ number_format($stok['jumlah'], 0, ',', '.') }}</td>
                                        <td class="px-4 py-3 text-right">
                                            <span @class([
                                                'rounded-full px-2 py-0.5 text-xs font-semibold',
                                                'bg-emerald-100 text-emerald-800' => $stok['tersedia'] > 0,
                                                'bg-rose-100 text-rose-800' => $stok['tersedia'] <= 0,
                                            ])>{{ number_format($stok['tersedia'], 0, ',', '.') }}</span>
                                        </td>
                                        <td class="px-4 py-3 text-right text-amber-800">{{ number_format($stok['dipinjam'], 0, ',', '.') }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="px-5 py-10 text-center text-slate-500">Tidak ada data koleksi sesuai filter.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                        @break

                    @case('populer')
                        <table class="w-full min-w-[780px] text-left text-sm">
                            <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th class="px-4 py-3 text-center">Peringkat</th>
                                    <th class="px-4 py-3">Judul</th>
                                    <th class="px-4 py-3">Kategori</th>
                                    <th class="px-4 py-3">Pengarang</th>
                                    <th class="px-4 py-3">Penerbit</th>
                                    <th class="px-4 py-3 text-center">Tahun</th>
                                    <th class="px-4 py-3 text-right">Jumlah Pinjam</th>
                                    <th class="px-4 py-3 text-right">Sedang Dipinjam</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse ($data as $indeks => $baris)
                                    @php
                                        $buku = $baris->buku;
                                        $peringkat = ($data->currentPage() - 1) * $data->perPage() + $indeks + 1;
                                    @endphp
                                    <tr>
                                        <td class="px-4 py-3 text-center">
                                            <span @class([
                                                'inline-flex h-6 w-6 items-center justify-center rounded-full text-xs font-bold',
                                                'bg-indigo-100 text-indigo-800' => $peringkat <= 3,
                                                'bg-slate-100 text-slate-600' => $peringkat > 3,
                                            ])>{{ $peringkat }}</span>
                                        </td>
                                        <td class="px-4 py-3 font-medium text-slate-900">{{ $buku?->judul ?? '-' }}</td>
                                        <td class="px-4 py-3 text-slate-600">{{ $buku?->label_kategori ?? '-' }}</td>
                                        <td class="px-4 py-3 text-slate-700">{{ $buku?->pengarang ?? '-' }}</td>
                                        <td class="px-4 py-3 text-slate-600">{{ $buku?->penerbit ?? '-' }}</td>
                                        <td class="px-4 py-3 text-center text-slate-600">{{ $buku?->tahun ?? '-' }}</td>
                                        <td class="px-4 py-3 text-right font-semibold text-indigo-700">{{ number_format((int) $baris->jumlah_pinjam, 0, ',', '.') }}</td>
                                        <td class="px-4 py-3 text-right text-amber-800">{{ number_format((int) $baris->sedang_dipinjam, 0, ',', '.') }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="px-5 py-10 text-center text-slate-500">Belum ada transaksi peminjaman pada rentang tanggal ini.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                        @break

                    @case('peminjaman_aktif')
                        <table class="w-full min-w-[820px] text-left text-sm">
                            <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th class="px-4 py-3">Anggota</th>
                                    <th class="px-4 py-3">Judul</th>
                                    <th class="px-4 py-3">Kode Inventaris</th>
                                    <th class="px-4 py-3">Tanggal Pinjam</th>
                                    <th class="px-4 py-3">Jatuh Tempo</th>
                                    <th class="px-4 py-3 text-right">Terlambat</th>
                                    <th class="px-4 py-3">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse ($data as $item)
                                    @php $terlambatHari = $item->hari_terlambat; @endphp
                                    <tr>
                                        <td class="px-4 py-3">
                                            <p class="font-medium text-slate-900">{{ $item->anggota?->nama ?? '-' }}</p>
                                            <p class="font-mono text-xs text-slate-500">{{ $item->anggota?->nomor_anggota ?? '-' }}</p>
                                        </td>
                                        <td class="px-4 py-3">
                                            <p class="font-medium text-slate-800">{{ $item->buku?->judul ?? '-' }}</p>
                                            <p class="text-xs text-slate-500">{{ $item->buku?->label_kategori ?? '-' }}</p>
                                        </td>
                                        <td class="px-4 py-3 font-mono text-xs text-slate-700">{{ $item->eksemplar?->kode_inventaris ?? '-' }}</td>
                                        <td class="px-4 py-3 text-slate-600">{{ $item->tanggal_pinjam?->format('d/m/Y') ?? '-' }}</td>
                                        <td class="px-4 py-3 text-slate-600">{{ $item->jatuh_tempo?->format('d/m/Y') ?? '-' }}</td>
                                        <td class="px-4 py-3 text-right font-semibold {{ $terlambatHari > 0 ? 'text-rose-700' : 'text-slate-500' }}">
                                            {{ $terlambatHari > 0 ? $terlambatHari.' hari' : '0 hari' }}
                                        </td>
                                        <td class="px-4 py-3">
                                            <span @class([
                                                'rounded-full px-2.5 py-0.5 text-xs font-semibold',
                                                'bg-rose-100 text-rose-800' => $terlambatHari > 0,
                                                'bg-emerald-100 text-emerald-800' => $terlambatHari <= 0,
                                            ])>{{ $item->label_status }}</span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="px-5 py-10 text-center text-slate-500">Tidak ada peminjaman aktif sesuai filter.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                        @break

                    @case('keterlambatan')
                        <table class="w-full min-w-[900px] text-left text-sm">
                            <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th class="px-4 py-3">Anggota</th>
                                    <th class="px-4 py-3">Judul</th>
                                    <th class="px-4 py-3">Kode Inventaris</th>
                                    <th class="px-4 py-3">Jatuh Tempo</th>
                                    <th class="px-4 py-3 text-right">Lewat</th>
                                    <th class="px-4 py-3 text-right">Denda Berjalan</th>
                                    <th class="px-4 py-3 text-right">Denda Belum Lunas</th>
                                    <th class="px-4 py-3">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse ($data as $item)
                                    @php
                                        $dendaBerjalan = $laporanService->hitungDendaBerjalan($item, $pengaturan);
                                        $sisaDenda = $item->sisa_denda;
                                    @endphp
                                    <tr>
                                        <td class="px-4 py-3">
                                            <p class="font-medium text-slate-900">{{ $item->anggota?->nama ?? '-' }}</p>
                                            <p class="font-mono text-xs text-slate-500">{{ $item->anggota?->nomor_anggota ?? '-' }}</p>
                                        </td>
                                        <td class="px-4 py-3">
                                            <p class="font-medium text-slate-800">{{ $item->buku?->judul ?? '-' }}</p>
                                            @if ($item->tanggal_kembali)
                                                <p class="text-xs text-slate-500">Kembali: {{ $item->tanggal_kembali->format('d/m/Y') }}</p>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 font-mono text-xs text-slate-700">{{ $item->eksemplar?->kode_inventaris ?? '-' }}</td>
                                        <td class="px-4 py-3 text-slate-600">{{ $item->jatuh_tempo?->format('d/m/Y') ?? '-' }}</td>
                                        <td class="px-4 py-3 text-right font-semibold text-rose-700">{{ $item->hari_terlambat }} hari</td>
                                        <td class="px-4 py-3 text-right text-amber-800">Rp {{ number_format($dendaBerjalan, 0, ',', '.') }}</td>
                                        <td class="px-4 py-3 text-right font-semibold {{ $sisaDenda > 0 ? 'text-rose-700' : 'text-slate-500' }}">
                                            Rp {{ number_format($sisaDenda, 0, ',', '.') }}
                                        </td>
                                        <td class="px-4 py-3">
                                            <span @class([
                                                'rounded-full px-2.5 py-0.5 text-xs font-semibold',
                                                'bg-rose-100 text-rose-800' => $item->status === 'dipinjam' || $item->status_denda === 'belum_lunas',
                                                'bg-amber-100 text-amber-800' => $item->status === 'dikembalikan' && $item->status_denda === 'sebagian',
                                            ])>
                                                {{ $item->status === 'dipinjam' ? 'Aktif Terlambat' : $item->label_status_denda }}
                                            </span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="px-5 py-10 text-center text-slate-500">Tidak ada data keterlambatan atau denda belum lunas sesuai filter.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                        @break

                    @case('sirkulasi_bulanan')
                        <table class="w-full min-w-[640px] text-left text-sm">
                            <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th class="px-4 py-3">Bulan</th>
                                    <th class="px-4 py-3 text-right">Pinjam</th>
                                    <th class="px-4 py-3 text-right">Kembali</th>
                                    <th class="px-4 py-3 text-right">Terlambat</th>
                                    <th class="px-4 py-3 text-right">Perpanjangan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse ($data as $baris)
                                    <tr>
                                        <td class="px-4 py-3 font-medium text-slate-900">
                                            {{ $baris['label'] }}
                                            <span class="ml-1 font-mono text-xs font-normal text-slate-400">({{ $baris['periode'] }})</span>
                                        </td>
                                        <td class="px-4 py-3 text-right font-medium text-indigo-700">{{ number_format($baris['pinjam'], 0, ',', '.') }}</td>
                                        <td class="px-4 py-3 text-right text-emerald-700">{{ number_format($baris['kembali'], 0, ',', '.') }}</td>
                                        <td class="px-4 py-3 text-right text-rose-700">{{ number_format($baris['terlambat'], 0, ',', '.') }}</td>
                                        <td class="px-4 py-3 text-right text-amber-800">{{ number_format($baris['perpanjangan'], 0, ',', '.') }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-5 py-10 text-center text-slate-500">Belum ada aktivitas sirkulasi pada rentang tanggal ini.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                            @if ($data->isNotEmpty())
                                <tfoot class="border-t-2 border-slate-200 bg-slate-50 font-semibold text-slate-900">
                                    <tr>
                                        <td class="px-4 py-3">Total</td>
                                        <td class="px-4 py-3 text-right text-indigo-800">{{ number_format((int) $data->sum('pinjam'), 0, ',', '.') }}</td>
                                        <td class="px-4 py-3 text-right text-emerald-800">{{ number_format((int) $data->sum('kembali'), 0, ',', '.') }}</td>
                                        <td class="px-4 py-3 text-right text-rose-800">{{ number_format((int) $data->sum('terlambat'), 0, ',', '.') }}</td>
                                        <td class="px-4 py-3 text-right text-amber-800">{{ number_format((int) $data->sum('perpanjangan'), 0, ',', '.') }}</td>
                                    </tr>
                                </tfoot>
                            @endif
                        </table>
                        @break

                    @case('denda')
                        <table class="w-full min-w-[820px] text-left text-sm">
                            <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th class="px-4 py-3">Anggota</th>
                                    <th class="px-4 py-3">Judul Buku</th>
                                    <th class="px-4 py-3">Tanggal Bayar</th>
                                    <th class="px-4 py-3">Metode</th>
                                    <th class="px-4 py-3 text-right">Nominal</th>
                                    <th class="px-4 py-3">Petugas</th>
                                    <th class="px-4 py-3">Catatan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse ($data as $bayar)
                                    <tr>
                                        <td class="px-4 py-3">
                                            <p class="font-medium text-slate-900">{{ $bayar->anggota?->nama ?? '-' }}</p>
                                            <p class="font-mono text-xs text-slate-500">{{ $bayar->anggota?->nomor_anggota ?? '-' }}</p>
                                        </td>
                                        <td class="px-4 py-3 text-slate-800">{{ $bayar->peminjaman?->buku?->judul ?? '-' }}</td>
                                        <td class="px-4 py-3 text-slate-600">{{ $bayar->tanggal_bayar?->format('d/m/Y') ?? '-' }}</td>
                                        <td class="px-4 py-3">
                                            <span class="rounded-full bg-indigo-100 px-2.5 py-0.5 text-xs font-semibold text-indigo-800">
                                                {{ $bayar->label_metode }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-right font-semibold text-emerald-700">Rp {{ number_format((float) $bayar->jumlah, 0, ',', '.') }}</td>
                                        <td class="px-4 py-3 text-slate-700">{{ $bayar->penerima?->name ?? '-' }}</td>
                                        <td class="px-4 py-3 text-xs text-slate-500">{{ $bayar->catatan ?: '-' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="px-5 py-10 text-center text-slate-500">Belum ada pembayaran denda pada rentang tanggal ini.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                        @break
                @endswitch
            </div>

            @if ($data instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator && $data->hasPages())
                <div class="border-t border-slate-100 px-4 py-3">
                    {{ $data->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection
