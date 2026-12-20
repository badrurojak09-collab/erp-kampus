@extends('layouts.app')

@section('judul', 'Pemeriksaan Data PDDIKTI')

@section('konten')
    <div class="space-y-5">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Pemeriksaan Data Sebelum Sinkron (Preflight)</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Temuan di bawah tidak menghalangi sinkron. Perbaiki data agar hasil kirim ke Feeder lebih lengkap.
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('feeder.preflight.xlsx') }}"
                       class="rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-2 text-sm font-semibold text-emerald-700 hover:bg-emerald-100">Unduh XLSX</a>
                    <a href="{{ route('feeder.index') }}"
                       class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Kembali ke Sinkron</a>
                </div>
            </div>

            <div class="mt-4 flex flex-wrap gap-3">
                <div class="rounded-xl border px-4 py-3 text-sm {{ $hasil['total'] > 0 ? 'border-amber-200 bg-amber-50 text-amber-800' : 'border-emerald-200 bg-emerald-50 text-emerald-800' }}">
                    <span class="font-semibold">{{ $hasil['total'] }}</span> temuan pada
                    <span class="font-semibold">{{ $hasil['jumlah_kategori'] }}</span> kategori.
                </div>
            </div>
        </div>

        @if ($alasanBelumSiap)
            <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                {{ $alasanBelumSiap }}
                <a href="{{ route('pengaturan-sistem.edit') }}" class="font-semibold underline">Buka Pengaturan Sistem</a>
            </div>
        @endif

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 bg-slate-50 px-5 py-3">
                <h3 class="text-sm font-semibold text-slate-900">Ringkasan Temuan per Kategori</h3>
            </div>
            <div class="grid gap-3 p-5 sm:grid-cols-2 lg:grid-cols-5">
                @foreach ($hasil['kategori'] as $kategori)
                    <a href="#kategori-{{ $kategori['kunci'] }}"
                       class="rounded-xl border px-3 py-3 text-sm {{ $kategori['jumlah'] > 0 ? 'border-amber-200 bg-amber-50 text-amber-900 hover:bg-amber-100' : 'border-slate-200 bg-slate-50 text-slate-600 hover:bg-slate-100' }}">
                        <p class="text-xs">{{ $kategori['label'] }}</p>
                        <p class="mt-1 text-xl font-bold">{{ $kategori['jumlah'] }}</p>
                    </a>
                @endforeach
            </div>
        </div>

        @foreach ($hasil['kategori'] as $kategori)
            <div id="kategori-{{ $kategori['kunci'] }}" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-3">
                    <h3 class="text-sm font-semibold text-slate-900">{{ $kategori['label'] }}</h3>
                    <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $kategori['jumlah'] > 0 ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">
                        {{ $kategori['jumlah'] }} temuan
                    </span>
                </div>
                @if ($kategori['jumlah'] === 0)
                    <p class="px-5 py-4 text-sm text-slate-500">Tidak ada masalah pada kategori ini.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th class="px-5 py-2.5">Data</th>
                                    <th class="px-5 py-2.5">Masalah</th>
                                    <th class="px-5 py-2.5 text-right">Perbaiki</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($kategori['temuan'] as $temuan)
                                    <tr class="hover:bg-slate-50">
                                        <td class="px-5 py-2.5 font-medium text-slate-800">{{ $temuan['data'] }}</td>
                                        <td class="px-5 py-2.5 text-slate-600">{{ $temuan['masalah'] }}</td>
                                        <td class="whitespace-nowrap px-5 py-2.5 text-right">
                                            <a href="{{ $temuan['url'] }}"
                                               class="rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-100">Edit data</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if ($kategori['terpotong'])
                        <p class="border-t border-slate-100 px-5 py-3 text-xs text-slate-500">
                            Hanya {{ count($kategori['temuan']) }} temuan pertama yang ditampilkan. Unduh XLSX untuk daftar lengkap.
                        </p>
                    @endif
                @endif
            </div>
        @endforeach

        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5">
            <h3 class="text-sm font-semibold text-amber-900">Tetap Sinkron Meski Ada Temuan</h3>
            <p class="mt-1 text-xs text-amber-800">
                Sinkron tetap diizinkan. Pilih modul lalu tekan tombol "Tetap Sinkron"; data yang belum lengkap akan ditolak Feeder dan tercatat di riwayat.
            </p>
            <form method="POST" action="{{ route('feeder.sinkron') }}" class="mt-3 space-y-3"
                  onsubmit="return confirm('Masih ada {{ $hasil['total'] }} temuan data. Tetap sinkronkan ke PDDIKTI Feeder?');">
                @csrf
                <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($modulTersedia as $kunci => $opsi)
                        <label class="flex items-start gap-2 rounded-xl border border-amber-200 bg-white p-3 text-sm">
                            <input type="checkbox" name="modul[]" value="{{ $kunci }}" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-indigo-600"
                                   @checked(old('modul') === null || in_array($kunci, (array) old('modul'), true))>
                            <span>
                                <span class="block font-medium text-slate-800">{{ $opsi['label'] ?? $kunci }}</span>
                                <span class="block text-xs text-slate-500">{{ $opsi['keterangan'] ?? '' }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
                <button type="submit" class="rounded-lg bg-amber-600 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-700">
                    Tetap Sinkron
                </button>
            </form>
        </div>
    </div>
@endsection
