@extends('layouts.app')

@section('judul', 'Detail Yudisium')

@section('konten')
    <div class="space-y-5">
        @include('partials.dokumen-pratinjau')

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-indigo-600">Pengajuan Yudisium</p>
                    <h2 class="mt-1 text-lg font-semibold text-slate-900">{{ $yudisium->mahasiswa?->nama }}</h2>
                    <p class="text-sm text-slate-500">
                        {{ $yudisium->mahasiswa?->nim }} &middot; {{ $yudisium->mahasiswa?->prodi?->nama }}
                        &middot; {{ $yudisium->tahunAkademik?->label }}
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span @class([
                        'rounded-full px-2.5 py-1 text-xs font-semibold',
                        'bg-slate-100 text-slate-700' => in_array($yudisium->status, ['diajukan', 'validasi'], true),
                        'bg-sky-100 text-sky-800' => $yudisium->status === 'siap',
                        'bg-emerald-100 text-emerald-800' => $yudisium->status === 'lulus_yudisium',
                        'bg-rose-100 text-rose-800' => $yudisium->status === 'ditolak',
                    ])>{{ $yudisium->label_status }}</span>
                    <a href="{{ route('yudisium.index') }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali</a>
                </div>
            </div>

            <dl class="mt-5 grid gap-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <dt class="text-xs uppercase tracking-wide text-slate-500">Periode</dt>
                    <dd class="mt-1 font-medium text-slate-800">{{ $yudisium->periode }}</dd>
                </div>
                <div>
                    <dt class="text-xs uppercase tracking-wide text-slate-500">Tanggal Daftar</dt>
                    <dd class="mt-1 font-medium text-slate-800">{{ $yudisium->tanggal_daftar?->format('d/m/Y') ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs uppercase tracking-wide text-slate-500">Tanggal Yudisium</dt>
                    <dd class="mt-1 font-medium text-slate-800">{{ $yudisium->tanggal_yudisium?->format('d/m/Y') ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs uppercase tracking-wide text-slate-500">IPK / Total SKS</dt>
                    <dd class="mt-1 font-medium text-slate-800">
                        {{ $yudisium->ipk !== null ? number_format((float) $yudisium->ipk, 2, ',', '.') : '-' }} / {{ $yudisium->total_sks ?? '-' }}
                    </dd>
                </div>
                <div>
                    <dt class="text-xs uppercase tracking-wide text-slate-500">Nomor Ijazah</dt>
                    <dd class="mt-1 font-medium text-slate-800">{{ $yudisium->nomor_ijazah ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs uppercase tracking-wide text-slate-500">Tanggal Ijazah</dt>
                    <dd class="mt-1 font-medium text-slate-800">{{ $yudisium->tanggal_ijazah?->format('d/m/Y') ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs uppercase tracking-wide text-slate-500">Gelar</dt>
                    <dd class="mt-1 font-medium text-slate-800">{{ $yudisium->gelar ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs uppercase tracking-wide text-slate-500">Nomor SK</dt>
                    <dd class="mt-1 font-medium text-slate-800">{{ $yudisium->nomor_sk ?? '-' }}</dd>
                </div>
            </dl>

            @if ($yudisium->catatan)
                <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm text-slate-700">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Catatan</p>
                    <p class="mt-1 whitespace-pre-line">{{ $yudisium->catatan }}</p>
                </div>
            @endif

            @if ($yudisium->file_syarat)
                <p class="mt-4 text-sm"><a href="{{ asset('uploads/'.$yudisium->file_syarat) }}" target="_blank" class="font-medium text-indigo-700 hover:underline">Lihat file syarat</a></p>
            @endif

            @if (in_array($yudisium->status, ['siap', 'lulus_yudisium'], true))
                <div class="mt-5 flex flex-wrap gap-2">
                    @foreach ([
                        'surat-keterangan' => 'Surat Keterangan Lulus',
                        'berita-acara' => 'Berita Acara Yudisium',
                        'transkrip' => 'Transkrip Nilai Final',
                    ] as $kunci => $label)
                        <a href="{{ route('yudisium.'.$kunci.'.cetak', $yudisium) }}" target="_blank" rel="noopener"
                           class="rounded-lg bg-indigo-600 px-3 py-2 text-xs font-semibold text-white hover:bg-indigo-700">Cetak {{ $label }}</a>
                        <a href="{{ route('yudisium.'.$kunci.'.pdf', $yudisium) }}"
                           class="rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-2 text-xs font-semibold text-indigo-700 hover:bg-indigo-100">Unduh {{ $label }}</a>
                    @endforeach
                </div>
            @endif
        </div>

        @can('kelola', $yudisium)
            @include('master.partials.kesalahan-validasi')
            <form method="POST" action="{{ route('yudisium.putuskan', $yudisium) }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                @csrf
                <h3 class="text-sm font-semibold text-slate-900">Keputusan Yudisium & Data Ijazah</h3>
                <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <label for="status" class="mb-1 block text-xs font-medium text-slate-600">Status</label>
                        <select id="status" name="status" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            @foreach (\App\Models\Yudisium::STATUS as $nilai => $label)
                                <option value="{{ $nilai }}" @selected(old('status', $yudisium->status) === $nilai)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="tanggal_yudisium" class="mb-1 block text-xs font-medium text-slate-600">Tanggal Yudisium</label>
                        <input id="tanggal_yudisium" name="tanggal_yudisium" type="date" value="{{ old('tanggal_yudisium', $yudisium->tanggal_yudisium?->toDateString()) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="nomor_ijazah" class="mb-1 block text-xs font-medium text-slate-600">Nomor Ijazah</label>
                        <input id="nomor_ijazah" name="nomor_ijazah" type="text" maxlength="100" value="{{ old('nomor_ijazah', $yudisium->nomor_ijazah) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="tanggal_ijazah" class="mb-1 block text-xs font-medium text-slate-600">Tanggal Ijazah</label>
                        <input id="tanggal_ijazah" name="tanggal_ijazah" type="date" value="{{ old('tanggal_ijazah', $yudisium->tanggal_ijazah?->toDateString()) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="gelar" class="mb-1 block text-xs font-medium text-slate-600">Gelar</label>
                        <input id="gelar" name="gelar" type="text" maxlength="100" value="{{ old('gelar', $yudisium->gelar) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="nomor_sk" class="mb-1 block text-xs font-medium text-slate-600">Nomor SK</label>
                        <input id="nomor_sk" name="nomor_sk" type="text" maxlength="100" value="{{ old('nomor_sk', $yudisium->nomor_sk) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div class="sm:col-span-2 lg:col-span-3">
                        <label for="catatan" class="mb-1 block text-xs font-medium text-slate-600">Catatan</label>
                        <textarea id="catatan" name="catatan" rows="2" maxlength="2000" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('catatan', $yudisium->catatan) }}</textarea>
                    </div>
                </div>
                <button type="submit" class="mt-3 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Simpan Keputusan</button>
            </form>
        @endcan

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h3 class="text-sm font-semibold text-slate-900">Checklist Hasil Validasi</h3>
            <ul class="mt-4 space-y-2 text-sm">
                @foreach ($checklist['items'] as $item)
                    <li class="flex items-start gap-2 rounded-lg px-3 py-2 {{ $item['lulus'] ? 'bg-emerald-50 text-emerald-800' : 'bg-rose-50 text-rose-800' }}">
                        <span class="font-bold">{{ $item['lulus'] ? '✓' : '✗' }}</span>
                        <span>
                            <span class="font-medium">{{ $item['label'] }}</span>
                            <span class="block text-xs">{{ $item['keterangan'] }}</span>
                        </span>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
@endsection
