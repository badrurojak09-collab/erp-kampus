@extends('layouts.app')

@section('judul', 'Akreditasi')

@section('konten')
    @php $bisaKelola = $bisaKelola ?? (auth()->user()?->isAdminPmb() || auth()->user()?->isAdminSpmi()); @endphp

    @if ($perluPerhatian->isNotEmpty())
        <div class="mb-5 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
            <p class="font-semibold">Perhatian: {{ $perluPerhatian->count() }} akreditasi prodi habis atau akan habis dalam {{ $batasBulan }} bulan.</p>
            <ul class="mt-2 list-inside list-disc space-y-1 text-xs">
                @foreach ($perluPerhatian as $item)
                    <li>
                        {{ $item->prodi?->nama_lengkap }} &mdash;
                        {{ $item->label_peringatan }} pada {{ $item->masa_berlaku_akhir?->format('d/m/Y') }}
                        ({{ $item->status_kedaluwarsa === 'kedaluwarsa' ? 'lewat '.(abs($item->sisa_hari ?? 0)).' hari' : 'sisa '.($item->sisa_hari ?? 0).' hari' }}).
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $errors->first() }}</div>
    @endif

    <div class="mb-6 grid gap-4 lg:grid-cols-2">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-base font-semibold text-slate-900">Akreditasi Institusi</h2>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('akreditasi.institusi.persiapan') }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Persiapan</a>
                    @if ($bisaKelola)
                        <a href="{{ route('akreditasi.institusi.edit') }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Riwayat &amp; Ubah</a>
                    @endif
                </div>
            </div>
            <dl class="grid gap-x-6 gap-y-3 text-sm sm:grid-cols-3">
                <div><dt class="text-slate-500">Peringkat</dt><dd class="font-semibold text-slate-900">{{ $institusi->peringkat ?? '-' }}</dd></div>
                <div><dt class="text-slate-500">Lembaga</dt><dd class="text-slate-800">{{ $institusi->lembaga ?? '-' }}</dd></div>
                <div><dt class="text-slate-500">Nomor SK</dt><dd class="text-slate-800">{{ $institusi->nomor_sk ?? '-' }}</dd></div>
                <div><dt class="text-slate-500">Tanggal SK</dt><dd class="text-slate-800">{{ $institusi->tanggal_sk?->format('d/m/Y') ?? '-' }}</dd></div>
                <div><dt class="text-slate-500">Masa Berlaku</dt><dd class="text-slate-800">{{ $institusi->masa_berlaku_akhir?->format('d/m/Y') ?? '-' }}</dd></div>
                <div>
                    <dt class="text-slate-500">Status</dt>
                    <dd>
                        <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $institusi->kelas_peringatan }}">{{ $institusi->label_peringatan }}</span>
                        @if ($institusi->status_peringatan === 'kritis' || $institusi->status_kedaluwarsa === 'segera')
                            <span class="mt-1 block text-xs text-slate-500">{{ $institusi->label_status_kedaluwarsa }}</span>
                        @endif
                    </dd>
                </div>
            </dl>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-base font-semibold text-slate-900">Akses Cepat</h2>
            <div class="mt-3 grid gap-2 text-sm">
                <a href="{{ route('akreditasi.prodi.index') }}" class="rounded-xl border border-slate-200 px-4 py-3 font-medium text-slate-700 hover:bg-slate-50">Daftar Program Studi &amp; Status Akreditasi</a>
                <a href="{{ route('akreditasi.institusi.persiapan') }}" class="rounded-xl border border-slate-200 px-4 py-3 font-medium text-slate-700 hover:bg-slate-50">Persiapan Reakreditasi Institusi (Borang/LED &amp; Butir)</a>
                <a href="{{ route('spmi.dokumen.index') }}" class="rounded-xl border border-slate-200 px-4 py-3 font-medium text-slate-700 hover:bg-slate-50">Dokumen &amp; Kebijakan Mutu</a>
            </div>
        </div>
    </div>

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-base font-semibold text-slate-900">Riwayat Akreditasi Program Studi</h2>
            <p class="text-xs text-slate-500">Semua pengguna dapat melihat data. Hanya super admin, admin PMB, dan admin SPMI yang dapat mengubah.</p>
        </div>
        @if ($bisaKelola)
            <a href="{{ route('akreditasi.prodi.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                Tambah Akreditasi Prodi
            </a>
        @endif
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Program Studi</th>
                        <th class="px-5 py-3">Peringkat</th>
                        <th class="px-5 py-3">Lembaga</th>
                        <th class="px-5 py-3">Nomor SK</th>
                        <th class="px-5 py-3">Tanggal SK</th>
                        <th class="px-5 py-3">Masa Berlaku</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3">Berkas SK</th>
                        @if ($bisaKelola)
                            <th class="px-5 py-3 text-right">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($daftar as $item)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3 font-medium text-slate-800">
                                @if ($item->prodi)
                                    <a href="{{ route('akreditasi.prodi.show', $item->prodi) }}" class="hover:text-indigo-700">{{ $item->prodi->nama_lengkap }}</a>
                                @else
                                    -
                                @endif
                            </td>
                            <td class="px-5 py-3 text-slate-700">{{ $item->peringkat }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $item->lembaga }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $item->nomor_sk }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $item->tanggal_sk?->format('d/m/Y') }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $item->masa_berlaku_akhir?->format('d/m/Y') }}</td>
                            <td class="px-5 py-3">
                                <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $item->kelas_peringatan }}">{{ $item->label_peringatan }}</span>
                                @if ($item->status_peringatan === 'kritis' || $item->status_peringatan === 'segera')
                                    <span class="mt-1 block text-xs text-slate-500">{{ $item->label_status_kedaluwarsa }}</span>
                                @endif
                                @if ($item->sisa_hari !== null)
                                    <span class="mt-1 block text-xs text-slate-500">
                                        {{ $item->sisa_hari >= 0 ? 'Sisa '.$item->sisa_hari.' hari' : 'Lewat '.abs($item->sisa_hari).' hari' }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-xs">
                                @if ($item->file_sk)
                                    <a href="{{ asset('uploads/'.$item->file_sk) }}" target="_blank" class="text-indigo-700 hover:underline">Unduh</a>
                                @else
                                    <span class="text-slate-500">-</span>
                                @endif
                            </td>
                            @if ($bisaKelola)
                                <td class="px-5 py-3 text-right">
                                    <div class="flex justify-end gap-2">
                                        <a href="{{ route('akreditasi.prodi.edit', $item) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Ubah</a>
                                        <form method="POST" action="{{ route('akreditasi.prodi.destroy', $item) }}" onsubmit="return confirm('Hapus data akreditasi prodi ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-lg border border-rose-300 px-3 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-50">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $bisaKelola ? 9 : 8 }}" class="px-5 py-8 text-center text-slate-500">Belum ada data akreditasi prodi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($bisaKelola && $prodiTanpaAkreditasi->isNotEmpty())
        <p class="mt-3 text-xs text-slate-500">
            Prodi belum punya data akreditasi:
            {{ $prodiTanpaAkreditasi->map(fn ($p) => $p->nama_lengkap)->join(', ') }}.
        </p>
    @endif
@endsection
