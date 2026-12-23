@extends('layouts.app')

@section('judul', 'Berita & Agenda Kampus')

@section('konten')
    @include('cms.partials.nav')

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <form method="GET" action="{{ route('cms.artikel.index') }}" class="flex flex-wrap items-end gap-2">
            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-600">Tipe</label>
                <select name="tipe" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="">Semua Tipe</option>
                    @foreach ($tipePilihan as $kode => $label)
                        <option value="{{ $kode }}" @selected($filterTipe === $kode)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-600">Status</label>
                <select name="status" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="">Semua Status</option>
                    @foreach ($statusPilihan as $kode => $label)
                        <option value="{{ $kode }}" @selected($filterStatus === $kode)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-600">Cari Judul</label>
                <input name="q" type="search" value="{{ $cari }}" placeholder="Kata kunci..."
                       class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">Filter</button>
        </form>

        <a href="{{ route('cms.artikel.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
            + Tulis Berita / Agenda
        </a>
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Judul</th>
                        <th class="px-4 py-3">Tipe</th>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($artikel as $item)
                        <tr>
                            <td class="px-4 py-3">
                                <p class="font-semibold text-slate-900">
                                    {{ $item->judul }}
                                    @if ($item->is_unggulan)
                                        <span class="ml-1 inline-flex rounded-full bg-amber-100 px-2 py-0.5 text-[0.65rem] font-semibold text-amber-800">Sorotan</span>
                                    @endif
                                </p>
                                <p class="mt-0.5 text-xs text-slate-500">{{ \Illuminate\Support\Str::limit($item->ringkasan_tampil, 80) }}</p>
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-semibold text-indigo-700">
                                    {{ $item->label_tipe }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-600">
                                <p>Terbit: {{ $item->tanggal_publikasi?->format('d/m/Y') }}</p>
                                @if ($item->tipe === 'agenda' && $item->tanggal_acara)
                                    <p class="text-slate-500">Acara: {{ $item->tanggal_acara->format('d/m/Y') }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $item->status === 'publish' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $item->label_status }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex justify-end gap-3">
                                    @if ($item->status === 'publish')
                                        <a href="{{ route('berita.show', $item->slug) }}" target="_blank" rel="noopener" class="text-xs font-semibold text-slate-600 hover:underline">Lihat</a>
                                    @endif
                                    <a href="{{ route('cms.artikel.edit', $item) }}" class="text-xs font-semibold text-indigo-700 hover:underline">Edit</a>
                                    <form method="POST" action="{{ route('cms.artikel.destroy', $item) }}" onsubmit="return confirm('Hapus berita/agenda ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-sm text-slate-500">
                                Belum ada berita atau agenda kampus.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">
        {{ $artikel->links() }}
    </div>
@endsection
