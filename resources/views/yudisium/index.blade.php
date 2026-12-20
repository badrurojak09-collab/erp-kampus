@extends('layouts.app')

@section('judul', 'Yudisium')

@section('konten')
    <div class="space-y-5">
        @if (auth()->user()->isMahasiswa())
            <div class="grid gap-4 lg:grid-cols-2">
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 class="text-sm font-semibold text-slate-900">Checklist Validasi Yudisium</h2>
                    <p class="mt-1 text-xs text-slate-500">{{ $mahasiswa?->nama }} &middot; {{ $mahasiswa?->nim }} &middot; {{ $mahasiswa?->prodi?->nama }}</p>
                    @if ($checklist)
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
                    @else
                        <p class="mt-4 text-sm text-slate-500">Akun belum terhubung ke data mahasiswa.</p>
                    @endif
                </div>

                <form method="POST" action="{{ route('yudisium.store') }}" enctype="multipart/form-data" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    @csrf
                    <h2 class="text-sm font-semibold text-slate-900">Ajukan Yudisium</h2>
                    <p class="mt-1 text-xs text-slate-500">Pengajuan hanya dapat dikirim bila semua syarat checklist terpenuhi.</p>
                    @include('master.partials.kesalahan-validasi')
                    <div class="mt-3 space-y-3">
                        <div>
                            <label for="tahun_akademik_id" class="mb-1 block text-xs font-medium text-slate-600">Tahun Akademik</label>
                            <select id="tahun_akademik_id" name="tahun_akademik_id" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                @foreach ($tahunAkademik as $tahun)
                                    <option value="{{ $tahun->id }}" @selected((int) old('tahun_akademik_id', $tahunAktifId) === $tahun->id)>{{ $tahun->label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="periode" class="mb-1 block text-xs font-medium text-slate-600">Periode Yudisium</label>
                            <input id="periode" name="periode" type="text" required maxlength="100" placeholder="Contoh: Yudisium Periode I 2026" value="{{ old('periode') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label for="catatan" class="mb-1 block text-xs font-medium text-slate-600">Catatan (opsional)</label>
                            <textarea id="catatan" name="catatan" rows="2" maxlength="2000" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('catatan') }}</textarea>
                        </div>
                        <div>
                            <label for="file_syarat" class="mb-1 block text-xs font-medium text-slate-600">File Syarat (opsional, PDF/JPG/PNG)</label>
                            <input id="file_syarat" name="file_syarat" type="file" accept=".pdf,.jpg,.jpeg,.png" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    </div>
                    <button type="submit" class="mt-4 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700" @disabled(! $checklist || ! $checklist['lulus'])>Kirim Pengajuan Yudisium</button>
                </form>
            </div>
        @endif

        <div class="flex flex-wrap items-end justify-between gap-3">
            <form method="GET" action="{{ route('yudisium.index') }}" class="flex flex-wrap items-end gap-2">
                @if (! auth()->user()->isMahasiswa())
                    <div>
                        <label for="status" class="mb-1 block text-xs font-medium text-slate-500">Status</label>
                        <select id="status" name="status" class="w-44 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            <option value="">Semua</option>
                            @foreach (\App\Models\Yudisium::STATUS as $nilai => $label)
                                <option value="{{ $nilai }}" @selected((string) $statusTerpilih === (string) $nilai)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="tahun_akademik_id_filter" class="mb-1 block text-xs font-medium text-slate-500">Tahun Akademik</label>
                        <select id="tahun_akademik_id_filter" name="tahun_akademik_id" class="w-52 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            <option value="">Semua</option>
                            @foreach ($tahunAkademik as $tahun)
                                <option value="{{ $tahun->id }}" @selected((string) $tahunTerpilih === (string) $tahun->id)>{{ $tahun->label }}</option>
                            @endforeach
                        </select>
                    </div>
                    @if ($prodi->isNotEmpty())
                        <div>
                            <label for="prodi_id" class="mb-1 block text-xs font-medium text-slate-500">Prodi</label>
                            <select id="prodi_id" name="prodi_id" class="w-48 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                <option value="">Semua</option>
                                @foreach ($prodi as $item)
                                    <option value="{{ $item->id }}" @selected((string) $prodiTerpilih === (string) $item->id)>{{ $item->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Tampilkan</button>
                @endif
            </form>

            @can('validasiMassal', \App\Models\Yudisium::class)
                <form method="POST" action="{{ route('yudisium.validasi-massal') }}">
                    @csrf
                    <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">Validasi Massal</button>
                </form>
            @endcan
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Mahasiswa</th>
                            <th class="px-5 py-3">Periode</th>
                            <th class="px-5 py-3">Tahun</th>
                            <th class="px-5 py-3">IPK / SKS</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($daftar as $item)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3">
                                    <p class="font-medium text-slate-800">{{ $item->mahasiswa?->nama }}</p>
                                    <p class="text-xs text-slate-500">{{ $item->mahasiswa?->nim }} &middot; {{ $item->mahasiswa?->prodi?->nama }}</p>
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->periode }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->tahunAkademik?->label ?? '-' }}</td>
                                <td class="px-5 py-3 text-slate-600">
                                    {{ $item->ipk !== null ? number_format((float) $item->ipk, 2, ',', '.') : '-' }} / {{ $item->total_sks ?? '-' }}
                                </td>
                                <td class="px-5 py-3">
                                    <span @class([
                                        'rounded-full px-2.5 py-1 text-xs font-semibold',
                                        'bg-slate-100 text-slate-700' => in_array($item->status, ['diajukan', 'validasi'], true),
                                        'bg-sky-100 text-sky-800' => $item->status === 'siap',
                                        'bg-emerald-100 text-emerald-800' => $item->status === 'lulus_yudisium',
                                        'bg-rose-100 text-rose-800' => $item->status === 'ditolak',
                                    ])>{{ $item->label_status }}</span>
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <a href="{{ route('yudisium.show', $item) }}"
                                       class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-10 text-center text-slate-500">Belum ada data yudisium.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $daftar->links() }}
        </div>
    </div>
@endsection
