@extends('layouts.app')

@section('judul', 'Seleksi PMB')

@section('konten')
    <form method="GET" action="{{ route('pmb.seleksi.index') }}" class="mb-5 flex flex-wrap items-end gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <div class="w-full sm:w-auto">
            <label for="gelombang_id" class="mb-1 block text-sm font-medium text-slate-700">Gelombang</label>
            <select id="gelombang_id" name="gelombang_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm sm:max-w-xl" onchange="this.form.submit()">
                @foreach ($gelombangList as $g)
                    <option value="{{ $g->id }}" @selected($gelombang && $gelombang->id === $g->id)>
                        {{ $g->nama }} (daya tampung {{ $g->daya_tampung }} per prodi, {{ $g->label_status }})
                    </option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Tampilkan</button>
    </form>

    @if (! $gelombang)
        <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500">
            Belum ada gelombang pendaftaran. Tambahkan gelombang terlebih dahulu.
        </div>
    @else
        <div class="mb-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="text-sm text-slate-600">
                    <p class="font-semibold text-slate-900">{{ $gelombang->nama }}</p>
                    <p class="text-xs text-slate-500">
                        Daya tampung {{ $gelombang->daya_tampung }} lulus per prodi, cadangan {{ $cadanganPersen }}% dari daya tampung (minimal 1).
                        Skor akhir memakai bobot rapor {{ (float) \App\Models\PengaturanPmb::aktif()->bobot_rapor }}% dan tes {{ (float) \App\Models\PengaturanPmb::aktif()->bobot_tes }}%.
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <form method="POST" action="{{ route('pmb.seleksi.hitung') }}">
                        @csrf
                        <input type="hidden" name="gelombang_id" value="{{ $gelombang->id }}">
                        <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                            1. Hitung Peringkat per Prodi
                        </button>
                    </form>
                    <form method="POST" action="{{ route('pmb.seleksi.tetapkan') }}"
                          onsubmit="return confirm('Tetapkan status lulus, cadangan, dan tidak lulus untuk semua pendaftar berskor?')">
                        @csrf
                        <input type="hidden" name="gelombang_id" value="{{ $gelombang->id }}">
                        <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
                            2. Tetapkan Status Seleksi
                        </button>
                    </form>
                </div>
            </div>
            <p class="mt-3 text-xs text-slate-500">
                Peringkat dihitung dari skor akhir tertinggi per prodi pilihan pertama. Status hasil penetapan masih bisa diubah manual di halaman detail pendaftar. Pendaftar yang sudah daftar ulang atau gugur tidak diubah.
            </p>
        </div>

        @if ($errors->any())
            <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $errors->first() }}</div>
        @endif

        @forelse ($berskor as $prodiId => $daftar)
            @php $prodiNama = $daftar->first()?->prodiPilihan1?->nama_lengkap ?? '-'; @endphp
            <div class="mb-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 bg-slate-50 px-5 py-3">
                    <h2 class="text-sm font-semibold text-slate-900">{{ $prodiNama }}</h2>
                    <span class="text-xs text-slate-500">{{ $daftar->count() }} pendaftar berskor</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-white text-left text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-4 py-3">Peringkat</th>
                                <th class="px-4 py-3">Nomor</th>
                                <th class="px-4 py-3">Nama</th>
                                <th class="px-4 py-3">Rapor</th>
                                <th class="px-4 py-3">Tes</th>
                                <th class="px-4 py-3">Skor Akhir</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($daftar as $item)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-4 py-3 font-semibold text-slate-800">{{ $item->peringkat ?? '-' }}</td>
                                    <td class="px-4 py-3 font-mono text-xs text-slate-600">{{ $item->nomor_pendaftaran }}</td>
                                    <td class="px-4 py-3 font-medium text-slate-800">{{ $item->nama }}</td>
                                    <td class="px-4 py-3 text-slate-600">{{ number_format((float) $item->skor_rapor, 2, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-slate-600">{{ number_format((float) $item->skor_tes, 2, ',', '.') }}</td>
                                    <td class="px-4 py-3 font-semibold text-slate-900">{{ number_format((float) $item->skor_akhir, 2, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-slate-600">{{ $item->label_status }}</td>
                                    <td class="px-4 py-3 text-right">
                                        <a href="{{ route('pmb.pendaftaran.show', $item) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Detail</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @empty
            <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500">
                Belum ada pendaftar berskor pada gelombang ini. Isi skor rapor dan skor tes di halaman detail pendaftar.
            </div>
        @endforelse

        @if ($tanpaSkor->isNotEmpty())
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 bg-slate-50 px-5 py-3">
                    <h2 class="text-sm font-semibold text-slate-900">Belum Punya Skor ({{ $tanpaSkor->count() }})</h2>
                    <p class="text-xs text-slate-500">Pendaftar ini tidak ikut peringkat sampai skor rapor dan tes diisi.</p>
                </div>
                <ul class="divide-y divide-slate-100 text-sm">
                    @foreach ($tanpaSkor as $item)
                        <li class="flex flex-wrap items-center justify-between gap-2 px-5 py-3">
                            <span>
                                <span class="font-mono text-xs text-slate-500">{{ $item->nomor_pendaftaran }}</span>
                                <span class="ml-2 font-medium text-slate-800">{{ $item->nama }}</span>
                                <span class="ml-2 text-xs text-slate-500">{{ $item->prodiPilihan1?->nama_lengkap }}</span>
                            </span>
                            <a href="{{ route('pmb.pendaftaran.show', $item) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Isi Skor</a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    @endif
@endsection
