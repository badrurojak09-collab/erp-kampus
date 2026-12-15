@extends('layouts.app')

@section('judul', 'Akreditasi')

@section('konten')
    @php $pengguna = auth()->user(); @endphp

    @if ($perluPerhatian->isNotEmpty())
        <div class="mb-5 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
            <p class="font-semibold">Perhatian: {{ $perluPerhatian->count() }} akreditasi prodi habis atau akan habis dalam {{ $batasBulan }} bulan.</p>
            <ul class="mt-2 list-inside list-disc space-y-1 text-xs">
                @foreach ($perluPerhatian as $item)
                    <li>
                        {{ $item->prodi?->nama_lengkap }} &mdash;
                        {{ $item->label_status_kedaluwarsa }} pada {{ $item->masa_berlaku_akhir?->format('d/m/Y') }}
                        ({{ $item->status_kedaluwarsa === 'kedaluwarsa' ? 'lewat '.(abs($item->sisa_hari ?? 0)).' hari' : 'sisa '.($item->sisa_hari ?? 0).' hari' }}).
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $errors->first() }}</div>
    @endif

    <div class="mb-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-base font-semibold text-slate-900">Akreditasi Institusi</h2>
            @if ($pengguna->isAdminPmb())
                <a href="{{ route('akreditasi.institusi.edit') }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Ubah</a>
            @endif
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
                    <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $institusi->status_kedaluwarsa === 'aman' ? 'bg-emerald-100 text-emerald-800' : ($institusi->status_kedaluwarsa === 'segera' ? 'bg-amber-100 text-amber-800' : ($institusi->status_kedaluwarsa === 'kedaluwarsa' ? 'bg-rose-100 text-rose-800' : 'bg-slate-100 text-slate-600')) }}">
                        {{ $institusi->label_status_kedaluwarsa }}
                    </span>
                </dd>
            </div>
        </dl>
    </div>

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-base font-semibold text-slate-900">Akreditasi Program Studi</h2>
            <p class="text-xs text-slate-500">Semua pengguna dapat melihat data. Hanya super admin dan admin PMB yang dapat mengubah.</p>
        </div>
        @if ($pengguna->isAdminPmb())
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
                        @if ($pengguna->isAdminPmb())
                            <th class="px-5 py-3 text-right">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($daftar as $item)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3 font-medium text-slate-800">{{ $item->prodi?->nama_lengkap ?? '-' }}</td>
                            <td class="px-5 py-3 text-slate-700">{{ $item->peringkat }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $item->lembaga }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $item->nomor_sk }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $item->tanggal_sk?->format('d/m/Y') }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $item->masa_berlaku_akhir?->format('d/m/Y') }}</td>
                            <td class="px-5 py-3">
                                <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $item->status_kedaluwarsa === 'aman' ? 'bg-emerald-100 text-emerald-800' : ($item->status_kedaluwarsa === 'segera' ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-800') }}">
                                    {{ $item->label_status_kedaluwarsa }}
                                </span>
                                @if ($item->sisa_hari !== null)
                                    <span class="mt-1 block text-xs text-slate-500">
                                        {{ $item->sisa_hari >= 0 ? 'Sisa '.$item->sisa_hari.' hari' : 'Lewat '.abs($item->sisa_hari).' hari' }}
                                    </span>
                                @endif
                            </td>
                            @if ($pengguna->isAdminPmb())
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
                            <td colspan="{{ $pengguna->isAdminPmb() ? 8 : 7 }}" class="px-5 py-8 text-center text-slate-500">Belum ada data akreditasi prodi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($pengguna->isAdminPmb() && $prodiTanpaAkreditasi->isNotEmpty())
        <p class="mt-3 text-xs text-slate-500">
            Prodi belum punya data akreditasi:
            {{ $prodiTanpaAkreditasi->map(fn ($p) => $p->nama_lengkap)->join(', ') }}.
        </p>
    @endif
@endsection
