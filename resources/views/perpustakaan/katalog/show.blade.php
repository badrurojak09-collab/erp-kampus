@php
    $isPublik = (bool) ($publik ?? false);
    $bisaKelola = ! $isPublik && (auth()->user()?->isPustakawan() ?? false);
    $bisaReservasi = ! $isPublik && ! $bisaKelola && (auth()->user()?->isMahasiswa() || auth()->user()?->isDosen());
    $jumlahAntrean = (int) ($jumlahAntrean ?? 0);
    $reservasiSaya = $reservasiSaya ?? null;
    $sedangMeminjam = (bool) ($sedangMeminjam ?? false);
    $anggotaLogin = $anggotaLogin ?? null;
@endphp

@extends($isPublik ? 'layouts.publik' : 'layouts.app')

@section('judul', $isPublik ? $buku->judul.' · OPAC' : 'Detail & Eksemplar Buku')

@section('konten')
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            @if ($isPublik)
                <a href="{{ route('opac.index') }}" class="inline-flex items-center gap-1.5 text-sm text-slate-600 hover:text-slate-900">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                    Kembali ke OPAC
                </a>
            @elseif ($bisaKelola)
                <a href="{{ route('perpustakaan.buku.index') }}" class="inline-flex items-center gap-1.5 text-sm text-slate-600 hover:text-slate-900">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                    Kembali ke Data Buku
                </a>
            @else
                <a href="{{ route('perpustakaan.katalog.index') }}" class="inline-flex items-center gap-1.5 text-sm text-slate-600 hover:text-slate-900">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                    Kembali ke Katalog
                </a>
            @endif

            @if ($bisaKelola)
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('perpustakaan.label.pdf', ['buku_id' => $buku->id]) }}" target="_blank" class="rounded-lg border border-indigo-200 bg-indigo-50 px-3.5 py-2 text-sm font-medium text-indigo-800 hover:bg-indigo-100">Cetak Label QR</a>
                    <a href="{{ route('perpustakaan.katalog.show', $buku) }}" class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Lihat di Katalog</a>
                    <a href="{{ route('perpustakaan.buku.edit', $buku) }}" class="rounded-lg bg-indigo-600 px-3.5 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Ubah Buku</a>
                </div>
            @elseif ($bisaReservasi)
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('perpustakaan.pinjaman-saya.index') }}" class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Pinjaman &amp; Reservasi Saya</a>
                </div>
            @endif
        </div>

        <div class="grid gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:grid-cols-[128px_1fr]">
            <div>
                @if ($buku->cover_ada)
                    <img src="{{ $buku->cover_url }}" alt="Cover {{ $buku->judul }}" class="aspect-[3/4] w-32 rounded-xl border border-slate-200 object-cover">
                @else
                    <div class="flex aspect-[3/4] w-32 flex-col items-center justify-center rounded-xl border border-slate-200 bg-indigo-50 p-3 text-center text-indigo-800">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="h-8 w-8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/></svg>
                        <span class="mt-1 text-[11px] font-medium">Tanpa Cover</span>
                    </div>
                @endif
            </div>
            <div class="space-y-2">
                <div class="flex flex-wrap items-center gap-2">
                    <p class="text-xs font-semibold uppercase tracking-wide text-indigo-700">{{ $buku->label_kategori }}</p>
                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $buku->salinan_tersedia > 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                        {{ $buku->salinan_tersedia > 0 ? 'Tersedia '.$buku->salinan_tersedia : 'Stok Habis' }}
                    </span>
                    @if ($jumlahAntrean > 0)
                        <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800">
                            {{ $jumlahAntrean }} antrean reservasi
                        </span>
                    @endif
                </div>
                <h2 class="text-xl font-bold text-slate-900">{{ $buku->judul }}</h2>
                <p class="text-sm text-slate-700">{{ $buku->pengarang }}</p>
                <dl class="grid gap-x-6 gap-y-1.5 pt-2 text-sm sm:grid-cols-2">
                    <div><dt class="inline text-slate-500">Penerbit:</dt> <dd class="inline font-medium text-slate-800">{{ $buku->penerbit ?? '-' }}</dd></div>
                    <div><dt class="inline text-slate-500">Tahun:</dt> <dd class="inline font-medium text-slate-800">{{ $buku->tahun ?? '-' }}</dd></div>
                    <div><dt class="inline text-slate-500">ISBN:</dt> <dd class="inline font-mono text-xs text-slate-800">{{ $buku->isbn ?? '-' }}</dd></div>
                    <div><dt class="inline text-slate-500">Edisi:</dt> <dd class="inline font-medium text-slate-800">{{ $buku->edisi ?? '-' }}</dd></div>
                    <div><dt class="inline text-slate-500">Bahasa:</dt> <dd class="inline font-medium text-slate-800">{{ $buku->bahasa ?? 'Indonesia' }}</dd></div>
                    <div><dt class="inline text-slate-500">Lokasi Rak:</dt> <dd class="inline font-medium text-slate-800">{{ $buku->lokasi_rak ?? '-' }}</dd></div>
                </dl>
                @if ($buku->sinopsis)
                    <p class="pt-2 text-sm leading-relaxed text-slate-600">{{ $buku->sinopsis }}</p>
                @endif

                @if ($bisaReservasi)
                    <div class="pt-3">
                        @if ($reservasiSaya !== null)
                            <div class="flex flex-wrap items-center gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900">
                                <span>
                                    Status reservasi Anda: <strong>{{ $reservasiSaya->label_status }}</strong>
                                    @if ($reservasiSaya->urutan_antrean)
                                        (urutan antrean #{{ $reservasiSaya->urutan_antrean }})
                                    @endif
                                </span>
                                <form method="POST" action="{{ route('perpustakaan.reservasi.batal-saya', $reservasiSaya) }}" onsubmit="return confirm('Batalkan reservasi buku ini?');">
                                    @csrf
                                    <button type="submit" class="rounded-lg border border-rose-200 bg-white px-3 py-1 font-medium text-rose-700 hover:bg-rose-50">Batalkan</button>
                                </form>
                            </div>
                        @elseif ($sedangMeminjam)
                            <p class="text-xs font-medium text-emerald-700">Anda sedang meminjam buku ini.</p>
                        @elseif ($buku->salinan_tersedia <= 0)
                            @if ($anggotaLogin !== null && $anggotaLogin->status_efektif === 'aktif' && $anggotaLogin->aktif)
                                <form method="POST" action="{{ route('perpustakaan.reservasi.store-saya') }}" class="flex flex-wrap items-center gap-2">
                                    @csrf
                                    <input type="hidden" name="buku_id" value="{{ $buku->id }}">
                                    <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2m6-2a10 10 0 1 1-20 0 10 10 0 0 1 20 0Z"/></svg>
                                        Antre Reservasi Buku
                                    </button>
                                </form>
                            @elseif ($anggotaLogin === null)
                                <p class="text-xs text-amber-700">Akun Anda belum terdaftar sebagai anggota perpustakaan untuk melakukan reservasi.</p>
                            @else
                                <p class="text-xs text-rose-700">Status keanggotaan Anda tidak aktif atau sedang diblokir.</p>
                            @endif
                        @endif
                    </div>
                @endif
            </div>
        </div>

        @if ($bisaKelola)
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h3 class="mb-3 text-sm font-semibold text-slate-900">Tambah Eksemplar</h3>
                @include('master.partials.kesalahan-validasi')
                <form method="POST" action="{{ route('perpustakaan.eksemplar.store', $buku) }}" class="grid gap-3 sm:grid-cols-12">
                    @csrf
                    <div class="sm:col-span-3">
                        <label for="kode_inventaris" class="mb-1 block text-xs font-medium text-slate-600">Kode Inventaris</label>
                        <input id="kode_inventaris" name="kode_inventaris" type="text" maxlength="60" value="{{ old('kode_inventaris', $kodeBerikutnya) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-xs">
                    </div>
                    <div class="sm:col-span-3">
                        <label for="status" class="mb-1 block text-xs font-medium text-slate-600">Status</label>
                        <select id="status" name="status" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            @foreach (\App\Models\EksemplarBuku::STATUS as $kunci => $label)
                                <option value="{{ $kunci }}" @selected(old('status', 'tersedia') === $kunci)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="lokasi_rak" class="mb-1 block text-xs font-medium text-slate-600">Lokasi Rak</label>
                        <input id="lokasi_rak" name="lokasi_rak" type="text" maxlength="80" value="{{ old('lokasi_rak', $buku->lokasi_rak) }}" placeholder="Rak A-01" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="catatan" class="mb-1 block text-xs font-medium text-slate-600">Catatan</label>
                        <input id="catatan" name="catatan" type="text" maxlength="255" value="{{ old('catatan') }}" placeholder="Kondisi/info" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div class="flex items-end sm:col-span-2">
                        <button type="submit" class="w-full rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Tambah</button>
                    </div>
                </form>
            </div>
        @endif

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-3">
                <h3 class="text-sm font-semibold text-slate-900">Daftar Eksemplar ({{ $buku->eksemplar->count() }})</h3>
                <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800">
                    {{ $buku->salinan_tersedia }} tersedia / {{ $buku->jumlah_salinan }} aktif
                </span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full {{ $bisaKelola ? 'min-w-[700px]' : 'min-w-[520px]' }} text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Kode Inventaris</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3">Lokasi Rak</th>
                            <th class="px-5 py-3">Catatan</th>
                            @if ($bisaKelola)
                                <th class="px-5 py-3 text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($buku->eksemplar as $eks)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3 font-mono text-xs font-semibold text-slate-800">{{ $eks->kode_inventaris }}</td>
                                <td class="px-5 py-3">
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold
                                        @class([
                                            'bg-emerald-100 text-emerald-800' => $eks->status === 'tersedia',
                                            'bg-amber-100 text-amber-800' => $eks->status === 'dipinjam',
                                            'bg-rose-100 text-rose-800' => in_array($eks->status, ['rusak', 'hilang'], true),
                                            'bg-slate-100 text-slate-600' => $eks->status === 'dihentikan',
                                        ])">
                                        {{ $eks->label_status }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ $eks->lokasi_rak ?? '-' }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $eks->catatan ?? '-' }}</td>
                                @if ($bisaKelola)
                                    <td class="px-5 py-3">
                                        <div class="flex flex-wrap items-center justify-end gap-2">
                                            <a href="{{ route('perpustakaan.eksemplar.label', $eks) }}" target="_blank" class="rounded-lg border border-indigo-200 bg-indigo-50 px-2.5 py-1.5 text-xs font-medium text-indigo-800 hover:bg-indigo-100">Label QR</a>
                                            <a href="{{ route('perpustakaan.eksemplar.label', ['eksemplar' => $eks, 'unduh' => 1]) }}" class="rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">PDF</a>
                                            <details class="inline-block text-left">
                                                <summary class="cursor-pointer list-none rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Ubah</summary>
                                                <form method="POST" action="{{ route('perpustakaan.eksemplar.update', $eks) }}" class="mt-2 flex flex-col gap-2 rounded-xl border border-slate-200 bg-slate-50 p-3 sm:min-w-[240px]">
                                                    @csrf
                                                    @method('PUT')
                                                    <input name="kode_inventaris" type="text" maxlength="60" required value="{{ $eks->kode_inventaris }}" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 font-mono text-xs">
                                                    <select name="status" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                                                        @foreach (\App\Models\EksemplarBuku::STATUS as $kunci => $label)
                                                            <option value="{{ $kunci }}" @selected($eks->status === $kunci)>{{ $label }}</option>
                                                        @endforeach
                                                    </select>
                                                    <input name="lokasi_rak" type="text" maxlength="80" value="{{ $eks->lokasi_rak }}" placeholder="Lokasi rak" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                                                    <input name="catatan" type="text" maxlength="255" value="{{ $eks->catatan }}" placeholder="Catatan" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                                                    <button type="submit" class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700">Simpan</button>
                                                </form>
                                            </details>
                                            <form method="POST" action="{{ route('perpustakaan.eksemplar.destroy', $eks) }}" onsubmit="return confirm('Hapus eksemplar ini?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-50">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $bisaKelola ? 5 : 4 }}" class="px-5 py-8 text-center text-slate-500">
                                    {{ $bisaKelola ? 'Belum ada eksemplar tercatat. Tambahkan eksemplar menggunakan formulir di atas.' : 'Belum ada data eksemplar fisik yang tercatat.' }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
