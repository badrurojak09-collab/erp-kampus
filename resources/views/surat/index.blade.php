@extends('layouts.app')

@section('judul', 'Surat Menyurat')

@section('konten')
    <div class="space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <form method="GET" action="{{ route('surat.index') }}" class="flex flex-wrap items-end gap-2">
                <div>
                    <label for="q" class="mb-1 block text-xs font-medium text-slate-500">Cari</label>
                    <input id="q" name="q" type="search" value="{{ $filter['q'] }}" placeholder="Nomor, perihal, pengirim" class="w-52 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="jenis" class="mb-1 block text-xs font-medium text-slate-500">Jenis</label>
                    <select id="jenis" name="jenis" class="w-36 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua</option>
                        @foreach (\App\Models\Surat::JENIS as $nilai => $label)
                            <option value="{{ $nilai }}" @selected($filter['jenis'] === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="sifat" class="mb-1 block text-xs font-medium text-slate-500">Sifat</label>
                    <select id="sifat" name="sifat" class="w-32 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua</option>
                        @foreach (\App\Models\Surat::SIFAT as $nilai => $label)
                            <option value="{{ $nilai }}" @selected($filter['sifat'] === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="status" class="mb-1 block text-xs font-medium text-slate-500">Status</label>
                    <select id="status" name="status" class="w-32 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua</option>
                        @foreach (\App\Models\Surat::STATUS as $nilai => $label)
                            <option value="{{ $nilai }}" @selected($filter['status'] === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Tampilkan</button>
            </form>

            <div class="flex flex-wrap gap-2">
                <a href="{{ route('surat.pengajuan.index') }}" class="rounded-lg border border-indigo-200 bg-indigo-50 px-4 py-2 text-sm font-medium text-indigo-700 hover:bg-indigo-100">Pengajuan Mahasiswa ({{ $pengajuanMenunggu->count() }})</a>
                <form method="POST" action="{{ route('surat.sinkron-drive') }}" onsubmit="return confirm('Unggah scan surat lama yang belum ada di Google Drive?');">
                    @csrf
                    <button type="submit" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Sinkron Google Drive</button>
                </form>
                <a href="{{ route('surat.template.form') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Template Surat</a>
                <a href="{{ route('surat.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Tambah Surat</a>
            </div>
        </div>

        @if ($pengajuanMenunggu->isNotEmpty())
            <div class="overflow-hidden rounded-2xl border border-amber-200 bg-amber-50 shadow-sm">
                <div class="border-b border-amber-200 px-5 py-3">
                    <h2 class="text-sm font-semibold text-amber-900">Pengajuan Surat Mahasiswa Menunggu Verifikasi</h2>
                </div>
                <div class="divide-y divide-amber-100">
                    @foreach ($pengajuanMenunggu as $pengajuan)
                        <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-3 text-sm">
                            <div class="min-w-0">
                                <p class="font-medium text-slate-900">{{ $pengajuan->mahasiswa?->nama ?? '-' }} &middot; {{ $pengajuan->label_jenis_surat }}</p>
                                <p class="text-xs text-slate-600">{{ $pengajuan->perihal }} &middot; {{ $pengajuan->created_at?->format('d/m/Y H:i') }}</p>
                            </div>
                            <a href="{{ route('surat.show', $pengajuan) }}" class="rounded-lg border border-amber-300 bg-white px-3 py-1.5 text-xs font-medium text-amber-800 hover:bg-amber-100">Tinjau</a>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Nomor Surat</th>
                            <th class="px-5 py-3">Jenis</th>
                            <th class="px-5 py-3">Tanggal</th>
                            <th class="px-5 py-3">Pengirim / Tujuan</th>
                            <th class="px-5 py-3">Perihal</th>
                            <th class="px-5 py-3">Sifat</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3">Penyimpanan</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($surat as $item)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3 font-mono text-xs text-slate-700">{{ $item->nomor_surat ?? '(draf pengajuan)' }}</td>
                                <td class="px-5 py-3 text-slate-600">
                                    {{ $item->label_jenis }}
                                    @if ($item->sumber === 'mahasiswa')
                                        <span class="mt-0.5 block text-xs text-indigo-600">{{ $item->label_pengajuan_status }}</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->tanggal?->format('d/m/Y') }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->jenis === 'masuk' ? ($item->pengirim ?? '-') : ($item->tujuan ?? '-') }}</td>
                                <td class="px-5 py-3 text-slate-700">{{ $item->perihal }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->label_sifat }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->label_status }}</td>
                                <td class="px-5 py-3 text-xs text-slate-600">{{ $item->penyimpanan === 'drive' ? 'Google Drive' : ($item->penyimpanan === 'lokal' ? 'Lokal' : '-') }}</td>
                                <td class="px-5 py-3">
                                    <div class="flex justify-end gap-2">
                                        <a href="{{ route('surat.show', $item) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Detail</a>
                                        <a href="{{ route('surat.edit', $item) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Ubah</a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="px-5 py-10 text-center text-slate-500">Belum ada surat pada filter ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $surat->links() }}
        </div>
    </div>
@endsection
